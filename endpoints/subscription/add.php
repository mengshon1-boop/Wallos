<?php
error_reporting(E_ERROR | E_PARSE);
require_once '../../includes/connect_endpoint.php';
require_once '../../includes/validate_endpoint.php';
require_once '../../includes/inputvalidation.php';
require_once '../../includes/getsettings.php';
require_once '../../includes/ssrf_helper.php';

if (!file_exists('../../images/uploads/logos')) {
    mkdir('../../images/uploads/logos', 0777, true);
    mkdir('../../images/uploads/logos/avatars', 0777, true);
}

function sanitizeFilename($filename)
{
    $filename = preg_replace("/[^a-zA-Z0-9\s]/", "", $filename);
    $filename = str_replace(" ", "-", $filename);
    $filename = str_replace(".", "", $filename);
    return $filename;
}

function validateFileExtension($fileExtension)
{
    $allowedExtensions = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
    return in_array($fileExtension, $allowedExtensions);
}

function getLogoFromUrl($url, $uploadDir, $name, $settings, $i18n)
{
    $maxRedirects = 3;
    $currentUrl = $url;
    $ch = null;

    try {
        for ($i = 0; $i <= $maxRedirects; $i++) {
            if (!filter_var($currentUrl, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $currentUrl)) {
                return ['success' => false, 'message' => 'Invalid URL format.'];
            }

            $parts = parse_url($currentUrl);
            $host = $parts['host'];
            $port = $parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80);
            
            $ip = gethostbyname($host);

            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false 
                || is_cgnat_ip($ip)) {
                return ['success' => false, 'message' => 'Invalid IP Address.'];
            }

            $ch = curl_init($currentUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            curl_setopt($ch, CURLOPT_RESOLVE, ["$host:$port:$ip"]);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

            $imageData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

            if ($httpCode >= 300 && $httpCode < 400) {
                $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
                curl_close($ch);
                $ch = null;

                if (!$redirectUrl) {
                    break;
                }

                $currentUrl = $redirectUrl;
                continue; 
            }

            if ($imageData !== false && $httpCode === 200) {
                if ($contentType && strpos($contentType, 'image') === false) {
                    curl_close($ch);
                    return ['success' => false, 'message' => 'URL does not point to an image.'];
                }

                $finfo = new Finfo(FILEINFO_MIME_TYPE);
                $detectedType = $finfo->buffer($imageData);
                if (strpos($detectedType, 'image') === false) {
                    curl_close($ch);
                    return ['success' => false, 'message' => 'Downloaded content is not a valid image.'];
                }

                $timestamp = time();
                $fileName = $timestamp . '-' . sanitizeFilename($name) . '.png';
                $uploadFile = $uploadDir . $fileName;

                $saveResult = saveLogo($imageData, $uploadFile, $name, $settings);
                curl_close($ch);

                if ($saveResult) {
                    return ['success' => true, 'filename' => $fileName];
                } else {
                    if (file_exists($uploadFile)) {
                        unlink($uploadFile);
                    }
                    return ['success' => false, 'message' => 'Failed to process image.'];
                }
            }

            $error = curl_error($ch);
            $httpCodeMsg = "HTTP code: $httpCode";
            curl_close($ch);
            return ['success' => false, 'message' => translate('error_fetching_image', $i18n) . ': ' . ($error ?: $httpCodeMsg)];
        }

        return ['success' => false, 'message' => translate('error_fetching_image', $i18n) . ': Too many redirects.'];
    } catch (Exception $e) {
        if ($ch !== null) {
            curl_close($ch);
        }
        return ['success' => false, 'message' => translate('error_fetching_image', $i18n) . ': ' . $e->getMessage()];
    }
}

function saveLogo($imageData, $uploadFile, $name, $settings)
{
    $image = null;
    $tempFile = null;
    $imagick = null;
    $newImage = null;

    try {
        $image = @imagecreatefromstring($imageData);
        if ($image === false) {
            return false;
        }

        $removeBackground = isset($settings['removeBackground']) && $settings['removeBackground'] === 'true';
        $tempFile = tempnam(sys_get_temp_dir(), 'logo');

        imagealphablending($image, false);
        imagesavealpha($image, true);
        
        if (!imagepng($image, $tempFile)) {
            imagedestroy($image);
            unlink($tempFile);
            return false;
        }
        imagedestroy($image);
        $image = null;

        if (extension_loaded('imagick')) {
            try {
                $imagick = new Imagick($tempFile);
                $imagick->setImageFormat('png');

                if ($removeBackground) {
                    $imagick->setImageAlphaChannel(Imagick::ALPHACHANNEL_ACTIVATE);
                    $pixel = $imagick->getImagePixelColor(0, 0);
                    $color = $pixel->getColor();
                    if ($color['a'] > 0) {
                        $bgColor = "rgb({$color['r']},{$color['g']},{$color['b']})";
                        $fuzz = Imagick::getQuantum() * 0.1;
                        $imagick->transparentPaintImage($bgColor, 0, $fuzz, false);
                    }
                }

                $writeSuccess = $imagick->writeImage($uploadFile);
                $imagick->clear();
                $imagick->destroy();
                $imagick = null;

                unlink($tempFile);
                return $writeSuccess && file_exists($uploadFile);
            } catch (Exception $e) {
                if ($imagick !== null) {
                    $imagick->clear();
                    $imagick->destroy();
                }
                unlink($tempFile);
                return false;
            }
        } else {
            $newImage = @imagecreatefrompng($tempFile);
            if ($newImage === false) {
                unlink($tempFile);
                return false;
            }

            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);

            if ($removeBackground) {
                $transparent = imagecolorallocatealpha($newImage, 0, 0, 0, 127);
                imagefill($newImage, 0, 0, $transparent);
            }

            $writeSuccess = imagepng($newImage, $uploadFile);
            imagedestroy($newImage);
            $newImage = null;

            unlink($tempFile);
            return $writeSuccess && file_exists($uploadFile);
        }
    } catch (Exception $e) {
        if ($image !== null) {
            imagedestroy($image);
        }
        if ($newImage !== null) {
            imagedestroy($newImage);
        }
        if ($imagick !== null) {
            $imagick->clear();
            $imagick->destroy();
        }
        if ($tempFile !== null && file_exists($tempFile)) {
            unlink($tempFile);
        }
        if (file_exists($uploadFile)) {
            unlink($uploadFile);
        }
        return false;
    }
}

function resizeAndUploadLogo($uploadedFile, $uploadDir, $name, $settings)
{
    $targetWidth = 135;
    $targetHeight = 42;

    $timestamp = time();
    $originalFileName = $uploadedFile['name'];
    $fileExtension = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));
    
    if (!validateFileExtension($fileExtension)) {
        return "";
    }
    
    $fileName = $timestamp . '-' . sanitizeFilename($name) . '.' . $fileExtension;
    $uploadFile = $uploadDir . $fileName;
    $tempFile = null;
    $image = null;
    $resizedImage = null;

    try {
        if (!move_uploaded_file($uploadedFile['tmp_name'], $uploadFile)) {
            return "";
        }
        $tempFile = $uploadFile;

        $fileInfo = @getimagesize($uploadFile);
        if ($fileInfo === false) {
            if (file_exists($uploadFile)) {
                unlink($uploadFile);
            }
            return "";
        }

        $width = $fileInfo[0];
        $height = $fileInfo[1];

        if ($fileExtension === 'png') {
            $image = @imagecreatefrompng($uploadFile);
        } elseif ($fileExtension === 'jpg' || $fileExtension === 'jpeg') {
            $image = @imagecreatefromjpeg($uploadFile);
        } elseif ($fileExtension === 'gif') {
            $image = @imagecreatefromgif($uploadFile);
        } elseif ($fileExtension === 'webp') {
            $image = @imagecreatefromwebp($uploadFile);
        } else {
            if (file_exists($uploadFile)) {
                unlink($uploadFile);
            }
            return "";
        }

        if ($image === false) {
            if (file_exists($uploadFile)) {
                unlink($uploadFile);
            }
            return "";
        }

        if ($fileExtension === 'png') {
            imagesavealpha($image, true);
        }

        $newWidth = $width;
        $newHeight = $height;

        if ($width > $targetWidth) {
            $newWidth = (int) $targetWidth;
            $newHeight = (int) (($targetWidth / $width) * $height);
        }

        if ($newHeight > $targetHeight) {
            $newWidth = (int) (($targetHeight / $newHeight) * $newWidth);
            $newHeight = (int) $targetHeight;
        }

        $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
        if ($resizedImage === false) {
            imagedestroy($image);
            if (file_exists($uploadFile)) {
                unlink($uploadFile);
            }
            return "";
        }

        imagesavealpha($resizedImage, true);
        $transparency = imagecolorallocatealpha($resizedImage, 0, 0, 0, 127);
        imagefill($resizedImage, 0, 0, $transparency);
        imagecopyresampled($resizedImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $saveSuccess = false;
        if ($fileExtension === 'png') {
            $saveSuccess = imagepng($resizedImage, $uploadFile);
        } elseif ($fileExtension === 'jpg' || $fileExtension === 'jpeg') {
            $saveSuccess = imagejpeg($resizedImage, $uploadFile);
        } elseif ($fileExtension === 'gif') {
            $saveSuccess = imagegif($resizedImage, $uploadFile);
        } elseif ($fileExtension === 'webp') {
            $saveSuccess = imagewebp($resizedImage, $uploadFile);
        }

        imagedestroy($image);
        imagedestroy($resizedImage);

        if (!$saveSuccess) {
            if (file_exists($uploadFile)) {
                unlink($uploadFile);
            }
            return "";
        }

        return $fileName;
    } catch (Exception $e) {
        if ($image !== null) {
            imagedestroy($image);
        }
        if ($resizedImage !== null) {
            imagedestroy($resizedImage);
        }
        if ($tempFile !== null && file_exists($tempFile)) {
            unlink($tempFile);
        }
        return "";
    }
}

$isEdit = isset($_POST['id']) && $_POST['id'] != "";
$name = validate($_POST["name"]);
$price = $_POST['price'];
$currencyId = $_POST["currency_id"];
$frequency = $_POST["frequency"];
$cycle = $_POST["cycle"];
$nextPayment = $_POST["next_payment"];
$autoRenew = isset($_POST['auto_renew']) ? true : false;
$startDate = $_POST["start_date"];
$paymentMethodId = $_POST["payment_method_id"];
$payerUserId = $_POST["payer_user_id"];
$categoryId = $_POST['category_id'];
$notes = validate($_POST["notes"]);
$url = validate($_POST['url']);
$logoUrl = validate($_POST['logo-url']);
$logo = "";
$logoError = "";
$notify = isset($_POST['notifications']) ? true : false;
$notifyDaysBefore = $_POST['notify_days_before'];
$inactive = isset($_POST['inactive']) ? true : false;
$cancellationDate = $_POST['cancellation_date'] ?? null;
$replacementSubscriptionId = $_POST['replacement_subscription_id'];

if ($replacementSubscriptionId == 0 || $inactive == 0) {
    $replacementSubscriptionId = null;
}

if ($logoUrl !== "") {
    $result = getLogoFromUrl($logoUrl, '../../images/uploads/logos/', $name, $settings, $i18n);
    if ($result['success']) {
        $logo = $result['filename'];
    } else {
        $logoError = $result['message'];
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'Error',
            'message' => translate('error_fetching_image', $i18n) . ': ' . $logoError
        ]);
        exit();
    }
} else {
    if (!empty($_FILES['logo']['name'])) {
        $fileType = mime_content_type($_FILES['logo']['tmp_name']);
        if (strpos($fileType, 'image') === false) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'Error',
                'message' => translate('invalid_file_type', $i18n) ?? 'Invalid file type. Please upload an image file.'
            ]);
            exit();
        }
        
        $logo = resizeAndUploadLogo($_FILES['logo'], '../../images/uploads/logos/', $name, $settings);
        if ($logo === "") {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'Error',
                'message' => translate('error_processing_image', $i18n) ?? 'Error processing image. Please try a different file.'
            ]);
            exit();
        }
    }
}

if (!$isEdit) {
    $sql = "INSERT INTO subscriptions (
                        name, logo, price, currency_id, next_payment, cycle, frequency, notes, 
                        payment_method_id, payer_user_id, category_id, notify, inactive, url, 
                        notify_days_before, user_id, cancellation_date, replacement_subscription_id,
                        auto_renew, start_date
                    ) VALUES (
                        :name, :logo, :price, :currencyId, :nextPayment, :cycle, :frequency, :notes, 
                        :paymentMethodId, :payerUserId, :categoryId, :notify, :inactive, :url, 
                        :notifyDaysBefore, :userId, :cancellationDate, :replacement_subscription_id,
                        :autoRenew, :startDate
                    )";
} else {
    $id = $_POST['id'];
    $sql = "UPDATE subscriptions SET 
                        name = :name, 
                        price = :price, 
                        currency_id = :currencyId,
                        next_payment = :nextPayment, 
                        auto_renew = :autoRenew,
                        start_date = :startDate,
                        cycle = :cycle, 
                        frequency = :frequency, 
                        notes = :notes, 
                        payment_method_id = :paymentMethodId,
                        payer_user_id = :payerUserId, 
                        category_id = :categoryId, 
                        notify = :notify, 
                        inactive = :inactive, 
                        url = :url, 
                        notify_days_before = :notifyDaysBefore, 
                        cancellation_date = :cancellationDate, 
                        replacement_subscription_id = :replacement_subscription_id";

    if ($logo != "") {
        $sql .= ", logo = :logo";
    }

    $sql .= " WHERE id = :id AND user_id = :userId";
}

$stmt = $db->prepare($sql);
$stmt->bindParam(':name', $name, SQLITE3_TEXT);
if ($logo != "") {
    $stmt->bindParam(':logo', $logo, SQLITE3_TEXT);
}
$stmt->bindParam(':price', $price, SQLITE3_FLOAT);
$stmt->bindParam(':currencyId', $currencyId, SQLITE3_INTEGER);
$stmt->bindParam(':nextPayment', $nextPayment, SQLITE3_TEXT);
$stmt->bindParam(':autoRenew', $autoRenew, SQLITE3_INTEGER);
$stmt->bindParam(':startDate', $startDate, SQLITE3_TEXT);
$stmt->bindParam(':cycle', $cycle, SQLITE3_INTEGER);
$stmt->bindParam(':frequency', $frequency, SQLITE3_INTEGER);
$stmt->bindParam(':notes', $notes, SQLITE3_TEXT);
$stmt->bindParam(':paymentMethodId', $paymentMethodId, SQLITE3_INTEGER);
$stmt->bindParam(':payerUserId', $payerUserId, SQLITE3_INTEGER);
$stmt->bindParam(':categoryId', $categoryId, SQLITE3_INTEGER);
$stmt->bindParam(':notify', $notify, SQLITE3_INTEGER);
$stmt->bindParam(':inactive', $inactive, SQLITE3_INTEGER);
$stmt->bindParam(':url', $url, SQLITE3_TEXT);
$stmt->bindParam(':notifyDaysBefore', $notifyDaysBefore, SQLITE3_INTEGER);
$stmt->bindParam(':cancellationDate', $cancellationDate, SQLITE3_TEXT);
if ($isEdit) {
    $stmt->bindParam(':id', $id, SQLITE3_INTEGER);
}
$stmt->bindParam(':userId', $userId, SQLITE3_INTEGER);
$stmt->bindParam(':replacement_subscription_id', $replacementSubscriptionId, SQLITE3_INTEGER);

if ($stmt->execute()) {
    $success['status'] = "Success";
    $text = $isEdit ? "updated" : "added";
    $success['message'] = translate('subscription_' . $text . '_successfuly', $i18n);
    header('Content-Type: application/json');
    echo json_encode($success);
    $db->close();
    exit();
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'Error',
        'message' => translate('error', $i18n) . ": " . $db->lastErrorMsg()
    ]);
    $db->close();
    exit();
}
?>