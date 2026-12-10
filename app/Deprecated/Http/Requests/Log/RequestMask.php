<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log;

use App\Deprecated\Http\Requests\Log\Data\RequestHeaderData;

/**
 * Masks what a request log must never keep: the secret in an install or share path, and a header or a field whose
 * name says it holds a secret, such as a password, a token, a key, a cookie, a signature or a sign-in code.
 *
 * @deprecated
 */
final readonly class RequestMask
{
    /**
     * What a masked value is stored as.
     */
    public const string MASKED = '[masked]';

    /**
     * The paths that carry a secret: an install line's invitation code and a share's token.
     */
    private const string SECRET_PATH = '#^/(install|s)/[^/]+#';

    /**
     * A folder script's address, named by its one-time code.
     */
    private const string FOLDER_SCRIPT_PATH = '#^/[A-Za-z0-9_-]{43}\.sh$#';

    private const string SECRET_NAME = '/pass|token|secret|key|credential|cookie|auth|signature|code|ticket|stdin/i';

    /**
     * Each header with its values joined, or only marked as masked when its name says it holds a secret.
     *
     * @param  array<string, list<string|null>>  $headers
     * @return list<RequestHeaderData>
     */
    public function headers(array $headers): array
    {
        $items = [];

        foreach ($headers as $name => $values) {
            $isMasked = $this->isSecretName($name);

            $items[] = RequestHeaderData::from([
                'name' => $name,
                'value' => $this->value($isMasked, $values),
                'isMasked' => $isMasked,
            ]);
        }

        return $items;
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

    /**
     * The path with the secret it carries masked, as an install line's or a share's path does.
     */
    public function path(string $path): string
    {
        $masked = (string) preg_replace(self::SECRET_PATH, '/$1/'.self::MASKED, $path);

        return (string) preg_replace(self::FOLDER_SCRIPT_PATH, '/'.self::MASKED.'.sh', $masked);
    }

    private function isSecretName(string $name): bool
    {
        return preg_match(self::SECRET_NAME, $name) === 1;
    }

    /**
     * @param  list<string|null>  $values
     */
    private function value(bool $isMasked, array $values): string|null
    {
        if ($isMasked) {
            return null;
        }

        return implode(', ', array_filter($values, 'is_string'));
    }
}
