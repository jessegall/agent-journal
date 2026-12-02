<?php

declare(strict_types=1);

namespace App\Requests;

/**
 * Masks what a request log must never keep: a header or a field whose name says it holds a secret, such as a
 * password, a token, a key, a cookie, a signature or a sign-in code, at any depth.
 */
final readonly class RequestMask
{
    /**
     * What a masked value is stored as.
     */
    public const string MASKED = '[masked]';

    private const string SECRET_NAME = '/pass|token|secret|key|credential|cookie|auth|signature|code|ticket|stdin/i';

    /**
     * @param  array<string, list<string|null>>  $headers
     * @return array<string, list<string|null>|string>
     */
    public function headers(array $headers): array
    {
        $masked = [];

        foreach ($headers as $name => $values) {
            $masked[$name] = $this->isSecretName($name) ? self::MASKED : $values;
        }

        return $masked;
    }

    /**
     * @param  array<array-key, mixed>  $fields
     * @return array<array-key, mixed>
     */
    public function fields(array $fields): array
    {
        $masked = [];

        foreach ($fields as $name => $value) {
            $masked[$name] = match (true) {
                is_string($name) && $this->isSecretName($name) => self::MASKED,
                is_array($value) => $this->fields($value),
                default => $value,
            };
        }

        return $masked;
    }

    private function isSecretName(string $name): bool
    {
        return preg_match(self::SECRET_NAME, $name) === 1;
    }
}
