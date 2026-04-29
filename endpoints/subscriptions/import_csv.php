<?php
require_once '../../includes/connect_endpoint.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    die(json_encode([
        "success" => false,
        "message" => translate('session_expired', $i18n)
    ]));
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method"
    ]);
    exit;
}

if (!isset($_FILES['csv_file'])) {
    echo json_encode([
        "success" => false,
        "message" => "No file uploaded"
    ]);
    exit;
}

$file = $_FILES['csv_file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "success" => false,
        "message" => "File upload error: " . $file['error']
    ]);
    exit;
}

$currenciesByCode = array();
$query = "SELECT * FROM currencies WHERE user_id = :userId";
$stmt = $db->prepare($query);
$stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
$result = $stmt->execute();
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $currenciesByCode[strtoupper($row['code'])] = $row['id'];
}

$cyclesByName = array();
$query = "SELECT * FROM cycles";
$result = $db->query($query);
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $cyclesByName[strtolower($row['name'])] = $row['id'];
}

$categoriesByName = array();
$query = "SELECT * FROM categories WHERE user_id = :userId ORDER BY `order` ASC";
$stmt = $db->prepare($query);
$stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
$result = $stmt->execute();
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $categoriesByName[strtolower($row['name'])] = $row['id'];
}

$defaultPaymentMethodId = null;
$query = "SELECT id FROM payment_methods WHERE enabled=1 AND user_id = :userId ORDER BY `order` ASC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
$result = $stmt->execute();
if ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $defaultPaymentMethodId = $row['id'];
}

$defaultPayerUserId = null;
$query = "SELECT id FROM household WHERE user_id = :userId LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
$result = $stmt->execute();
if ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $defaultPayerUserId = $row['id'];
}

$defaultCurrencyId = null;
$query = "SELECT main_currency FROM user WHERE id = :userId";
$stmt = $db->prepare($query);
$stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
$result = $stmt->execute();
if ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $defaultCurrencyId = $row['main_currency'];
}

$defaultCategoryId = isset($categoriesByName['no category']) ? $categoriesByName['no category'] : null;
if (!$defaultCategoryId && !empty($categoriesByName)) {
    $defaultCategoryId = reset($categoriesByName);
}

$handle = fopen($file['tmp_name'], 'r');
if ($handle === false) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to open uploaded file"
    ]);
    exit;
}

$headers = fgetcsv($handle);
if ($headers === false) {
    fclose($handle);
    echo json_encode([
        "success" => false,
        "message" => "File is empty or not a valid CSV"
    ]);
    exit;
}

$headerMap = array();
foreach ($headers as $index => $header) {
    $normalizedHeader = trim(strtolower($header));
    $headerMap[$normalizedHeader] = $index;
}

$requiredFields = ['name', 'price'];
foreach ($requiredFields as $field) {
    if (!isset($headerMap[$field])) {
        fclose($handle);
        echo json_encode([
            "success" => false,
            "message" => "Missing required column: " . ucfirst($field)
        ]);
        exit;
    }
}

$successCount = 0;
$errorRows = array();
$rowNumber = 1;

while (($data = fgetcsv($handle)) !== false) {
    $rowNumber++;
    $errors = array();
    
    $name = isset($headerMap['name']) ? trim($data[$headerMap['name']]) : '';
    $price = isset($headerMap['price']) ? trim($data[$headerMap['price']]) : '';
    $currency = isset($headerMap['currency']) ? trim(strtoupper($data[$headerMap['currency']])) : '';
    $cycle = isset($headerMap['cycle']) ? trim(strtolower($data[$headerMap['cycle']])) : '';
    $frequency = isset($headerMap['frequency']) ? trim($data[$headerMap['frequency']]) : '';
    $nextPayment = isset($headerMap['next payment']) ? trim($data[$headerMap['next payment']]) : '';
    $category = isset($headerMap['category']) ? trim(strtolower($data[$headerMap['category']])) : '';
    $disabled = isset($headerMap['disabled']) ? trim(strtolower($data[$headerMap['disabled']])) : '';

    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (!is_numeric($price) || floatval($price) < 0) {
        $errors[] = "Price must be a valid non-negative number";
    } else {
        $price = floatval($price);
    }

    $currencyId = $defaultCurrencyId;
    if (!empty($currency)) {
        if (isset($currenciesByCode[$currency])) {
            $currencyId = $currenciesByCode[$currency];
        } else {
            $errors[] = "Currency '$currency' not found. Available currencies: " . implode(', ', array_keys($currenciesByCode));
        }
    }
    if (!$currencyId) {
        $errors[] = "No valid currency specified and no default currency available";
    }

    $cycleId = 3;
    if (!empty($cycle)) {
        if (isset($cyclesByName[$cycle])) {
            $cycleId = $cyclesByName[$cycle];
        } else {
            $errors[] = "Cycle '$cycle' is invalid. Valid cycles: daily, weekly, monthly, yearly";
        }
    }

    $frequencyValue = 1;
    if (!empty($frequency)) {
        if (is_numeric($frequency) && intval($frequency) >= 1 && intval($frequency) <= 366) {
            $frequencyValue = intval($frequency);
        } else {
            $errors[] = "Frequency must be a number between 1 and 366";
        }
    }

    $nextPaymentDate = date('Y-m-d');
    if (!empty($nextPayment)) {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nextPayment, $matches)) {
            $year = (int)$matches[1];
            $month = (int)$matches[2];
            $day = (int)$matches[3];
            if (checkdate($month, $day, $year)) {
                $nextPaymentDate = $nextPayment;
            } else {
                $errors[] = "Next Payment '$nextPayment' is not a valid date (invalid month/day). Use YYYY-MM-DD with valid values.";
            }
        } else {
            $errors[] = "Next Payment '$nextPayment' is not a valid date format. Use YYYY-MM-DD.";
        }
    }

    $categoryId = $defaultCategoryId;
    if (!empty($category)) {
        if (isset($categoriesByName[$category])) {
            $categoryId = $categoriesByName[$category];
        } else {
            $errors[] = "Category '$category' not found. Available categories: " . implode(', ', array_keys($categoriesByName));
        }
    }
    if (!$categoryId) {
        $errors[] = "No valid category specified and no default category available";
    }

    $inactive = 0;
    if (!empty($disabled)) {
        if ($disabled === 'yes' || $disabled === '1' || $disabled === 'true') {
            $inactive = 1;
        } elseif ($disabled === 'no' || $disabled === '0' || $disabled === 'false') {
            $inactive = 0;
        } else {
            $errors[] = "Disabled must be 'Yes' or 'No'";
        }
    }

    if (!empty($errors)) {
        $errorRows[] = array(
            'row' => $rowNumber,
            'name' => $name,
            'errors' => $errors
        );
        continue;
    }

    $sql = "INSERT INTO subscriptions (
                name, price, currency_id, cycle, frequency, next_payment, 
                category_id, inactive, user_id, payment_method_id, payer_user_id,
                auto_renew, start_date, notify, notify_days_before, notes, url
            ) VALUES (
                :name, :price, :currencyId, :cycle, :frequency, :nextPayment,
                :categoryId, :inactive, :userId, :paymentMethodId, :payerUserId,
                1, :startDate, 0, -1, '', ''
            )";
    
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
    $stmt->bindValue(':price', $price, SQLITE3_FLOAT);
    $stmt->bindValue(':currencyId', $currencyId, SQLITE3_INTEGER);
    $stmt->bindValue(':cycle', $cycleId, SQLITE3_INTEGER);
    $stmt->bindValue(':frequency', $frequencyValue, SQLITE3_INTEGER);
    $stmt->bindValue(':nextPayment', $nextPaymentDate, SQLITE3_TEXT);
    $stmt->bindValue(':categoryId', $categoryId, SQLITE3_INTEGER);
    $stmt->bindValue(':inactive', $inactive, SQLITE3_INTEGER);
    $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':paymentMethodId', $defaultPaymentMethodId, SQLITE3_INTEGER);
    $stmt->bindValue(':payerUserId', $defaultPayerUserId, SQLITE3_INTEGER);
    $stmt->bindValue(':startDate', $nextPaymentDate, SQLITE3_TEXT);

    if ($stmt->execute()) {
        $successCount++;
    } else {
        $errorRows[] = array(
            'row' => $rowNumber,
            'name' => $name,
            'errors' => array("Database error: " . $db->lastErrorMsg())
        );
    }
}

fclose($handle);

$db->close();

$totalRows = $rowNumber - 1;
$result = array(
    "success" => true,
    "total" => $totalRows,
    "imported" => $successCount,
    "failed" => count($errorRows),
    "errors" => $errorRows
);

echo json_encode($result);
exit;
?>
