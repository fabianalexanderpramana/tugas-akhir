<?php
require_once __DIR__ . "/csrf.php";
require_once __DIR__ . "/logger.php";

if (isset($_GET["get_token"])) {
    // konfigurasi atribut <secure-form> dari frontend
    $methods = $_GET["methods"] ?? (defined("CSRF_DEFAULT_METHODS") ? CSRF_DEFAULT_METHODS : "synchronizer,signed-double-submit");
    $sameSite = $_GET["samesite"] ?? (defined("CSRF_DEFAULT_SAMESITE") ? CSRF_DEFAULT_SAMESITE : "Strict");
    SecureFormLogger::write("verify.get_token.request", [
        "methods" => $methods,
        "samesite" => $sameSite,
    ]);

    $token = Csrf::generateToken([
            "methods" => $methods,
            "samesite" => $sameSite
        ]);

    $methodsNorm = array_filter(array_map(
        fn($s) => strtolower(trim((string)$s)),
        explode(",", (string)$methods)
    ));
    $signed = (in_array("signed-double-submit", $methodsNorm, true) || in_array("sds", $methodsNorm, true))
        ? Csrf::signToken($token)
        : null;

    echo json_encode([
        "token" => $token,
        "signed_token" => $signed
    ]);
    SecureFormLogger::write("verify.get_token.response", [
        "token" => $token,
        "signed_token" => $signed,
    ]);
    exit;
}
