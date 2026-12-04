<?php

declare(strict_types=1);

namespace MageSuite\ExtendedException\Service;

class RequestDataSanitizer
{
    public const MASK = '******';

    protected const SENSITIVE_KEY_FRAGMENTS = [
        'pass',
        'pwd',
        'secret',
        'token',
        'form_key',
        'authorization',
        'api_key',
        'cc_number',
        'cc_cid',
        'cvv',
        'card_number',
    ];

    protected const ALLOWED_SERVER_KEYS = [
        'REQUEST_METHOD',
        'REQUEST_URI',
        'HTTP_HOST',
        'HTTP_REFERER',
        'HTTP_USER_AGENT',
        'HTTP_ACCEPT',
        'CONTENT_TYPE',
        'SERVER_NAME',
        'SERVER_PORT',
        'HTTPS',
        'SCRIPT_NAME',
        'REQUEST_TIME_FLOAT',
    ];

    public function maskSensitiveValues(array $data): array
    {
        foreach ($data as $key => $value) {
            $data[$key] = $this->maskValue((string)$key, $value);
        }

        return $data;
    }

    public function filterServerData(array $serverData): array
    {
        return array_intersect_key($serverData, array_flip(self::ALLOWED_SERVER_KEYS));
    }

    public function getCookieNames(array $cookies): array
    {
        return array_keys($cookies);
    }

    protected function maskValue(string $key, mixed $value): mixed
    {
        if ($this->isSensitiveKey($key)) {
            return self::MASK;
        }

        if (is_array($value)) {
            return $this->maskSensitiveValues($value);
        }

        return $value;
    }

    protected function isSensitiveKey(string $key): bool
    {
        $normalizedKey = strtolower($key);

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalizedKey, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
