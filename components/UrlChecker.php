<?php

namespace app\components;

/**
 * Проверка валидности и доступности URL без использования внешних API.
 */
class UrlChecker
{
    /**
     * Проверяет валидность URL (http/https и атрибуты).
     * @param string $url
     * @return bool
     */
    public static function isValid(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Проверяет доступность ресурса по URL (HEAD-запрос с таймаутом).
     * Учитывает редиректы (один уровень).
     * @param string $url
     * @param int $timeoutSeconds
     * @return bool true если ресурс доступен (HTTP 2xx или 3xx после редиректа)
     */
    public static function isAccessible(string $url, int $timeoutSeconds = 10): bool
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'HEAD',
                'timeout' => $timeoutSeconds,
                'ignore_errors' => true,
                'user_agent' => 'Mozilla/5.0 (compatible; ShortLinkChecker/1.0)',
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);

        $headers = @get_headers($url, true, $context);
        if ($headers === false || empty($headers)) {
            return false;
        }

        $statusLine = is_array($headers[0]) ? $headers[0][0] : $headers[0];
        if (!preg_match('#HTTP/\d\.\d\s+(\d+)#', $statusLine, $m)) {
            return false;
        }
        $code = (int) $m[1];
        if ($code >= 200 && $code < 400) {
            return true;
        }
        // Один уровень редиректа
        if (($code === 301 || $code === 302 || $code === 303) && !empty($headers['Location'])) {
            $location = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
            $location = trim($location);
            if ($location !== '' && $location !== $url) {
                if (strpos($location, 'http') !== 0) {
                    $location = $url . (strpos($location, '/') === 0 ? $location : '/' . $location);
                }
                $headers2 = @get_headers($location, true, $context);
                if ($headers2 !== false && !empty($headers2)) {
                    $line2 = is_array($headers2[0]) ? $headers2[0][0] : $headers2[0];
                    if (preg_match('#HTTP/\d\.\d\s+(\d+)#', $line2, $m2) && (int)$m2[1] >= 200 && (int)$m2[1] < 400) {
                        return true;
                    }
                }
            }
        }
        return false;
    }
}
