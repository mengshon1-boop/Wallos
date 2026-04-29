<?php
require_once '../../includes/connect_endpoint.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    die(json_encode([
        "success" => false,
        "message" => translate('session_expired', $i18n)
    ]));
}

require_once '../../includes/getdbkeys.php';

$currenciesById = array();
foreach ($currencies as $id => $currency) {
    $currenciesById[$id] = $currency['code'];
}

$categoriesById = array();
foreach ($categories as $id => $category) {
    $categoriesById[$id] = $category['name'];
}

$cyclesById = array();
foreach ($cycles as $id => $cycle) {
    $cyclesById[$id] = $cycle['name'];
}

$query = "SELECT * FROM subscriptions WHERE user_id = :userId";
$stmt = $db->prepare($query);
$stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
$result = $stmt->execute();

$output = fopen('php://temp', 'w');

$headers = array(
    'Name',
    'Price',
    'Currency',
    'Cycle',
    'Frequency',
    'Next Payment',
    'Category',
    'Disabled'
);
fputcsv($output, $headers);

while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $cycleName = isset($cyclesById[$row['cycle']]) ? $cyclesById[$row['cycle']] : '';
    $currencyCode = isset($currenciesById[$row['currency_id']]) ? $currenciesById[$row['currency_id']] : '';
    $categoryName = isset($categoriesById[$row['category_id']]) ? $categoriesById[$row['category_id']] : '';
    
    $csvRow = array(
        $row['name'],
        $row['price'],
        $currencyCode,
        $cycleName,
        $row['frequency'],
        $row['next_payment'],
        $categoryName,
        $row['inactive'] ? 'Yes' : 'No'
    );
    fputcsv($output, $csvRow);
}

rewind($output);
$csvContent = stream_get_contents($output);
fclose($output);

$db->close();

$filename = 'subscriptions_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo chr(0xEF) . chr(0xBB) . chr(0xBF);
echo $csvContent;
exit;
?>
