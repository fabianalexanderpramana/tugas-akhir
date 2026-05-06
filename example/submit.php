<?php
require_once __DIR__ . "/../secure-form/backend/csrf.php";
require_once __DIR__ . "/../secure-form/backend/logger.php";

$token = $_POST["csrf_token"] ?? null;
$cookieName = defined("CSRF_COOKIE_NAME") ? CSRF_COOKIE_NAME : "csrf_cookie";
$cookieVal = $_COOKIE[$cookieName] ?? null;

SecureFormLogger::write("example.submit.start", [
    "action" => "example/submit.php",
    "post_text" => $_POST["text"] ?? null,
    "csrf_token_post" => $token,
    "cookie_name" => $cookieName,
    "cookie_value" => $cookieVal,
    "db_enabled" => isset($db) && ($db instanceof mysqli),
]);

if (!Csrf::validate($token, $cookieVal)) {
    SecureFormLogger::write("example.submit.csrf_failed", [
        "csrf_token_post" => $token,
        "cookie_value" => $cookieVal,
    ]);
    die("CSRF validation failed!");
}

$text = trim($_POST["text"] ?? "");

if ($text === "") {
    http_response_code(400);
    die("Input tidak lengkap.");
}

if (!isset($db) || !($db instanceof mysqli)) {
    http_response_code(500);
    die("DB nonaktif. Aktifkan `db.enabled=true` di `secure-form/config.php`.");
}

if ($db->connect_errno) {
    http_response_code(500);
    die("Gagal konek DB: " . htmlspecialchars($db->connect_error));
}

$stmt = $db->prepare("INSERT INTO tbl_text (txt_value) VALUES (?)");
if (!$stmt) {
    http_response_code(500);
    die("Gagal prepare query.");
}

$stmt->bind_param("s", $text);
if (!$stmt->execute()) {
    http_response_code(500);
    die("Gagal simpan data.");
}

SecureFormLogger::write("example.submit.db_insert_ok", [
    "table" => "tbl_text",
    "field" => "txt_value",
    "insert_id" => (int)$stmt->insert_id,
    "text" => $text,
]);

echo "<h3>Submit Berhasil</h3>";
echo "Text: " . htmlspecialchars($text) . "<br>";
echo "ID: " . (int)$stmt->insert_id . "<br>";
echo "<br>";
echo "<a href=\"index.php\"><button type=\"button\">Kembali</button></a>";
