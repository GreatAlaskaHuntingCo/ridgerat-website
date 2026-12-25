<?php
// Waitlist handler for ridgerat.com.
// Adds each email to private/waitlist.php (a folder visitors can never open)
// and emails a short note to the address below. No outside service.
// Same spam checks as the contact form.

$TO        = 'hello@ridgerat.com';
$FROM      = 'website@ridgerat.com';
$FROM_NAME = 'RidgeRat website';
$MAX_PER_HOUR = 5;
$MIN_SECONDS  = 2;
$LIST = __DIR__ . '/private/waitlist.php';

$wantsJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

function finish($ok, $message) {
    global $wantsJson;
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($ok ? 200 : 400);
        echo json_encode(array('ok' => $ok, 'message' => $message));
    } else {
        header('Location: ./?' . ($ok ? 'sent=1' : 'error=1') . '#waitlist');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./');
    exit;
}

$generic = 'Sorry, that didn\'t go through. Please email hello@ridgerat.com instead.';
$thanks  = 'You\'re on the list! We\'ll email you when RidgeRat is ready.';

if (!empty($_POST['website'])) { finish(true, $thanks); }

$started = isset($_POST['t']) ? (int) $_POST['t'] : 0;
$elapsed = time() - (int) floor($started / 1000);
if ($started <= 0 || $elapsed < $MIN_SECONDS || $elapsed > 86400) { finish(false, $generic); }

$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
$limitFile = rtrim(sys_get_temp_dir(), '/') . '/ridgerat-signup-' . hash('sha256', $ip . __FILE__);
$now = time();
$hits = array();
if (is_readable($limitFile)) {
    foreach (explode(',', (string) @file_get_contents($limitFile)) as $h) {
        if ((int) $h > $now - 3600) { $hits[] = (int) $h; }
    }
}
if (count($hits) >= $MAX_PER_HOUR) { finish(false, 'Too many tries from here in the last hour. Please try again later.'); }

$email = strtolower(trim(preg_replace('/[\r\n\t,"]+/', '', isset($_POST['email']) ? (string) $_POST['email'] : '')));
if (strlen($email) > 200 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    finish(false, 'Please enter a valid email address.');
}

$hits[] = $now;
@file_put_contents($limitFile, implode(',', $hits), LOCK_EX);

// The list file starts with a line that stops PHP, so even if the folder's
// lock ever failed, opening it in a browser would show nothing.
if (!file_exists($LIST)) {
    if (@file_put_contents($LIST, "<?php exit; ?>\nemail,signed_up_utc\n", LOCK_EX) === false) { finish(false, $generic); }
}
$existing = (string) @file_get_contents($LIST);
if (strpos($existing, "\n" . $email . ',') !== false) { finish(true, $thanks); }
if (@file_put_contents($LIST, $email . ',' . gmdate('Y-m-d H:i') . "\n", FILE_APPEND | LOCK_EX) === false) {
    finish(false, $generic);
}

$headers  = "From: $FROM_NAME <$FROM>\r\n";
$headers .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
@mail($TO, 'RidgeRat waitlist: new sign-up', "New waitlist sign-up: $email\n\nThe full list is in private/waitlist.php on the hosting (cPanel File Manager).\n", $headers, '-f' . $FROM);

finish(true, $thanks);
