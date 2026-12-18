<?php
declare(strict_types=1);

function sendPortfolioContact(array $contact): bool
{
    $url = getenv("PORTFOLIO_MAIL_URL");
    $key = getenv("PORTFOLIO_HMAC_KEY");
    if (!is_string($url) || !preg_match('~\Ahttps://script\.google\.com/macros/s/[a-zA-Z0-9_-]+/exec\z~', $url)
        || !is_string($key) || !preg_match('~\A[a-f0-9]{64}\z~', $key)) {
        return false;
    }

    try {
        $payload = json_encode([
            "ts" => time(),
            "id" => bin2hex(random_bytes(16)),
            "name" => $contact["name"],
            "email" => $contact["email"],
            "company" => $contact["company"],
            "message" => $contact["message"],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $body = json_encode([
            "payload" => $payload,
            "sig" => hash_hmac("sha256", $payload, $key),
        ], JSON_THROW_ON_ERROR);

        $request = static function (string $target, string $method, ?string $data = null): array {
            $http = [
                "method" => $method,
                "timeout" => 6,
                "follow_location" => 0,
                "ignore_errors" => true,
                "header" => "Accept: application/json\r\nConnection: close\r\n",
            ];
            if ($data !== null) {
                $http["header"] .= "Content-Type: application/json; charset=utf-8\r\n";
                $http["content"] = $data;
            }
            $res = @file_get_contents($target, false, stream_context_create(["http" => $http]), 0, 10000);
            return [$res, $http_response_header ?? []];
        };

        [$res, $headers] = $request($url, "POST", $body);
        if (preg_match('~\s30[23]\s~', $headers[0] ?? "")) {
            foreach ($headers as $header) {
                if (stripos($header, "Location: ") !== 0) {
                    continue;
                }
                $redirect = trim(substr($header, 10));
                // Apps Script serves ContentService responses from this Google host.
                // Do not resend the signed POST data when retrieving that response.
                if (!preg_match('~\Ahttps://script\.googleusercontent\.com/macros/echo\?[^ \r\n]+\z~', $redirect)) {
                    return false;
                }
                [$res, $headers] = $request($redirect, "GET");
                break;
            }
        }
        if (!is_string($res) || !preg_match('~\s200\s~', $headers[0] ?? "")) {
            return false;
        }
        $reply = json_decode($res, true, 4, JSON_THROW_ON_ERROR);
        return is_array($reply) && ($reply["ok"] ?? false) === true;
    } catch (Throwable $e) {
        return false;
    }
}
