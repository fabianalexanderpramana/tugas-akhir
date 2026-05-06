<?php
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/logger.php";

class Csrf {
    private static function ensureSessionActive(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function generateToken($options = []) {
        self::ensureSessionActive();

        $methodsRaw = is_array($options) ? ($options["methods"] ?? "synchronizer,signed-double-submit") : "synchronizer,signed-double-submit";
        $sameSiteRaw = is_array($options) ? ($options["samesite"] ?? "Strict") : "Strict";

        $methods = self::normalizeMethods($methodsRaw);
        $sameSite = self::normalizeSameSite($sameSiteRaw);

        $token = bin2hex(random_bytes(32));
        SecureFormLogger::write("csrf.generateToken.start", [
            "methods_raw" => $methodsRaw,
            "methods_normalized" => $methods,
            "samesite" => $sameSite,
            "token" => $token,
            "session_id" => session_id(),
        ]);

        // Metode 1: Synchronizer Token Pattern (session token + hidden input)
        if (in_array("synchronizer", $methods, true)) {
            $_SESSION["csrf_token"] = $token;
            SecureFormLogger::write("csrf.generateToken.session_set", [
                "token" => $token,
                "session_id" => session_id(),
            ]);
        }

        // Metode 2: Signed Double-Submit Cookie (cookie token.signature + hidden input)
        if (in_array("signed-double-submit", $methods, true)) {
            $signature = hash_hmac("sha256", $token, SECRET_KEY);
            $signed = $token . "." . $signature;

            // sameSite hanya aktif jika pakai cookie
            setcookie(
                defined("CSRF_COOKIE_NAME") ? CSRF_COOKIE_NAME : "csrf_cookie",
                $signed,
                [
                    "expires" => time() + (defined("CSRF_COOKIE_EXPIRES_SECONDS") ? CSRF_COOKIE_EXPIRES_SECONDS : 3600),
                    "path" => defined("CSRF_COOKIE_PATH") ? CSRF_COOKIE_PATH : "/",
                    "secure" => defined("CSRF_COOKIE_SECURE") ? CSRF_COOKIE_SECURE : false,
                    "httponly" => defined("CSRF_COOKIE_HTTPONLY") ? CSRF_COOKIE_HTTPONLY : false,
                    "samesite" => $sameSite
                ]
            );
            SecureFormLogger::write("csrf.generateToken.cookie_set", [
                "cookie_name" => defined("CSRF_COOKIE_NAME") ? CSRF_COOKIE_NAME : "csrf_cookie",
                "cookie_value" => $signed,
                "samesite" => $sameSite,
            ]);
        } else {
            // hapus cookie CSRF supaya tidak ikut tervalidasi dan menyebabkan tidak cocok
            setcookie(
                defined("CSRF_COOKIE_NAME") ? CSRF_COOKIE_NAME : "csrf_cookie",
                "",
                [
                    "expires" => time() - 3600, //metode hapus: set ulang cookie di waktu yang sudah lewat
                    "path" => defined("CSRF_COOKIE_PATH") ? CSRF_COOKIE_PATH : "/",
                    "secure" => defined("CSRF_COOKIE_SECURE") ? CSRF_COOKIE_SECURE : false,
                    "httponly" => defined("CSRF_COOKIE_HTTPONLY") ? CSRF_COOKIE_HTTPONLY : false,
                    "samesite" => $sameSite
                ]
            );
            SecureFormLogger::write("csrf.generateToken.cookie_cleared", [
                "cookie_name" => defined("CSRF_COOKIE_NAME") ? CSRF_COOKIE_NAME : "csrf_cookie",
                "samesite" => $sameSite,
            ]);
        }

        SecureFormLogger::write("csrf.generateToken.done", [
            "token" => $token,
        ]);
        return $token;
    }

    public static function signToken(string $token): string {
        $signature = hash_hmac("sha256", $token, SECRET_KEY);
        return $token . "." . $signature;
    }

    public static function validate($token, $cookie) {
        self::ensureSessionActive();

        if (!$token) return false;
        $signedTokenOk = false;
        $rawToken = $token;
        SecureFormLogger::write("csrf.validate.start", [
            "token_input" => $token,
            "cookie_present" => (bool)$cookie,
            "cookie_value" => $cookie,
            "session_token_present" => isset($_SESSION["csrf_token"]),
            "session_token" => $_SESSION["csrf_token"] ?? null,
            "session_id" => session_id(),
        ]);

        // jika token yang dikirim berbentuk "token.signature"
        if (is_string($token) && str_contains($token, ".")) {
            $parts = explode(".", $token, 2);
            if (count($parts) !== 2) return false;
            [$rawToken, $sig] = $parts;
            $check = hash_hmac("sha256", $rawToken, SECRET_KEY);
            if (!hash_equals($check, $sig)) return false;
            $token = $rawToken;
            $signedTokenOk = true;
            SecureFormLogger::write("csrf.validate.signed_token_ok", [
                "raw_token" => $rawToken,
            ]);
        }

        // jika token sudah signed & valid, dianggap cukup meski cookie/session tidak cocok
        // mencegah kegagalan karena cookie/session lama yang masih tersimpan di browser
        if ($signedTokenOk) {
            SecureFormLogger::write("csrf.validate.ok", [
                "reason" => "signed_token_ok",
                "raw_token" => $rawToken,
            ]);
            return true;
        }

        // validasi synchronizer hanya jika server sebelumnya set token di session.
        if (isset($_SESSION["csrf_token"])) {
            if (!hash_equals($_SESSION["csrf_token"], $token)) {
                SecureFormLogger::write("csrf.validate.fail", [
                    "reason" => "session_mismatch",
                    "token" => $token,
                    "session_token" => $_SESSION["csrf_token"],
                ]);
                return false;
            }
        }

        // validasi signed double-submit hanya jika cookie ada
        if ($cookie) {
            $parts = explode(".", $cookie, 2);
            if (count($parts) !== 2) return false;

            [$cookieToken, $signature] = $parts;
            $check = hash_hmac("sha256", $cookieToken, SECRET_KEY);

            if (!hash_equals($check, $signature)) {
                SecureFormLogger::write("csrf.validate.fail", [
                    "reason" => "cookie_signature_mismatch",
                    "cookie_token" => $cookieToken,
                    "token" => $token,
                ]);
                return false;
            }
            if (!hash_equals($cookieToken, $token)) {
                SecureFormLogger::write("csrf.validate.fail", [
                    "reason" => "cookie_token_mismatch",
                    "cookie_token" => $cookieToken,
                    "token" => $token,
                ]);
                return false;
            }
        }

        // Jika session token tidak ada DAN cookie tidak ada, valid hanya jika token yang dikirim sudah signed & valid.
        if (!isset($_SESSION["csrf_token"]) && !$cookie && !$signedTokenOk) return false;

        SecureFormLogger::write("csrf.validate.ok", [
            "reason" => "session_and_or_cookie_ok",
            "token" => $token,
        ]);
        return true;
    }

    private static function normalizeMethods($methodsRaw) {
        if (!is_string($methodsRaw)) return ["synchronizer", "signed-double-submit"];
        $parts = array_filter(array_map("trim", explode(",", $methodsRaw)));
        $map = [
            //penulisan csrf-methods singkat
            "syn" => "synchronizer",
            "sds" => "signed-double-submit",
            // penulisan csrf-methods lengkap
            "synchronizer" => "synchronizer",
            "signed-double-submit" => "signed-double-submit",
        ];
        $allowed = ["synchronizer", "signed-double-submit"];
        $methods = [];
        foreach ($parts as $p) {
            $p = strtolower($p);
            $normalized = $map[$p] ?? null;
            if ($normalized && in_array($normalized, $allowed, true)) $methods[] = $normalized;
        }
        // default kalau input kosong / tidak valid
        return $methods ?: ["synchronizer", "signed-double-submit"];
    }

    private static function normalizeSameSite($sameSiteRaw) {
        $v = is_string($sameSiteRaw) ? strtolower(trim($sameSiteRaw)) : "strict";
        return match ($v) {
            "strict" => "Strict",
            "lax" => "Lax",
            "none" => "None",
            default => "Strict"
        };
    }
}
