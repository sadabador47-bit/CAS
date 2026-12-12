<?php

namespace App\Support;

final class GoogleAvatar
{
    public static function url(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) > 2048
            || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($value);
        $host = strtolower($parts['host'] ?? '');

        if (($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)
            || ($host !== 'googleusercontent.com'
                && !str_ends_with($host, '.googleusercontent.com'))) {
            return null;
        }

        return $value;
    }
}
