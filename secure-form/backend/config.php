<?php

session_start();

$userConfig = require __DIR__ . "/../config.php";

define("SECRET_KEY", (string)($userConfig["csrf"]["secret_key"] ?? "KEY_RANDOM_256BIT"));

define("SECUREFORM_LOG_ENABLED", (bool)($userConfig["log"]["enabled"] ?? false));
define("SECUREFORM_LOG_FILE", (string)($userConfig["log"]["file"] ?? (__DIR__ . "/../logs/secure-form.log")));

define("CSRF_DEFAULT_METHODS", (string)($userConfig["csrf"]["default_methods"] ?? "synchronizer,signed-double-submit"));
define("CSRF_DEFAULT_SAMESITE", (string)($userConfig["csrf"]["default_samesite"] ?? "Strict"));

define("CSRF_COOKIE_NAME", (string)($userConfig["csrf"]["cookie"]["name"] ?? "csrf_cookie"));
define("CSRF_COOKIE_EXPIRES_SECONDS", (int)($userConfig["csrf"]["cookie"]["expires_seconds"] ?? 3600));
define("CSRF_COOKIE_PATH", (string)($userConfig["csrf"]["cookie"]["path"] ?? "/"));
define("CSRF_COOKIE_SECURE", (bool)($userConfig["csrf"]["cookie"]["secure"] ?? false));
define("CSRF_COOKIE_HTTPONLY", (bool)($userConfig["csrf"]["cookie"]["httponly"] ?? false));

$db = null;
$dbCfg = $userConfig["db"] ?? null;
if (is_array($dbCfg) && ($dbCfg["enabled"] ?? false)) {
    $db = new mysqli(
        (string)($dbCfg["host"] ?? "localhost"),
        (string)($dbCfg["username"] ?? "root"),
        (string)($dbCfg["password"] ?? ""),
        (string)($dbCfg["database"] ?? "")
    );

    $charset = (string)($dbCfg["charset"] ?? "utf8mb4");
    if ($charset !== "") {
        $db->set_charset($charset);
    }
}
