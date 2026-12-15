<?php

namespace gateway\easy_pay_gateway\service;

final class EasyPayConfigValidator
{
    public static function merchant(array $config)
    {
        $id = trim((string) ($config['merchant_id'] ?? ''));
        $key = (string) ($config['merchant_key'] ?? '');
        if (preg_match('/^[1-9]\d{0,18}$/', $id) !== 1) {
            throw new \RuntimeException('商户 ID 必须是 1 至 19 位正整数');
        }
        if (strlen($key) < 8 || strlen($key) > 128) {
            throw new \RuntimeException('商户密钥长度须为 8 至 128 字节');
        }
        return ['merchant_id' => $id, 'merchant_key' => $key];
    }

    public static function submitUrl($value)
    {
        $parts = parse_url(trim((string) $value));
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'], $parts['path'])
            || strtolower($parts['scheme']) !== 'https' || trim((string) $parts['path'], '/') === ''
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            throw new \RuntimeException('收银台提交地址必须是完整的 HTTPS URL');
        }
        $host = self::usableHost(strtolower((string) $parts['host']));
        if ($host === false || !self::usablePort($parts)) {
            throw new \RuntimeException('请填写服务商提供的收银台地址');
        }
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        return 'https://' . $host . $port . '/' . ltrim((string) $parts['path'], '/');
    }

    public static function callbackBaseUrl($value)
    {
        $parts = parse_url(trim((string) $value));
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || strtolower($parts['scheme']) !== 'https'
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            throw new \RuntimeException('回调站点地址无效');
        }
        $host = self::usableHost(strtolower((string) $parts['host']));
        if ($host === false || !self::usablePort($parts)) {
            throw new \RuntimeException('回调站点主机无效');
        }
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        $path = isset($parts['path']) ? '/' . trim($parts['path'], '/') : '';
        return 'https://' . $host . $port . rtrim($path, '/');
    }

    private static function usableHost($host)
    {
        // A terminal DNS root dot is equivalent to the host without it.
        // Normalize before checking placeholder domains.
        if (substr($host, -1) === '.') {
            $host = substr($host, 0, -1);
        }
        if ($host === '' || substr($host, -1) === '.') {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            return false;
        }
        return preg_match('/(?:^|\.)(?:example\.(?:com|net|org)|example|invalid|test|localhost)$/', $host) !== 1 ? $host : false;
    }

    private static function usablePort(array $parts)
    {
        return !isset($parts['port']) || ((int) $parts['port'] >= 1 && (int) $parts['port'] <= 65535);
    }
}
