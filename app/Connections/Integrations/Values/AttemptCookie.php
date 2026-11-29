<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use App\Connections\Exceptions\IntegrationAttemptRefused;

/**
 * The cookie a browser holds for one Connect attempt on the callback origin: the attempt's id and the browser's secret.
 */
final readonly class AttemptCookie
{
    public const string PREFIX = 'journal_connect_';

    public function __construct(public string $attemptId, public string $browser) {}

    /**
     * The attempt cookies among the cookies a browser sent; every other cookie is left out.
     *
     * @param  array<string, mixed>  $sent
     * @return list<self>
     */
    public static function listOf(array $sent): array
    {
        $cookies = [];

        foreach ($sent as $name => $value) {
            if (is_string($value) && str_starts_with((string) $name, self::PREFIX)) {
                $cookies[] = new self(substr((string) $name, strlen(self::PREFIX)), $value);
            }
        }

        return $cookies;
    }

    /**
     * The browser secret the attempt's own cookie holds.
     *
     * @param  list<self>  $cookies
     *
     * @throws IntegrationAttemptRefused when the browser holds no cookie of the attempt
     */
    public static function browserOf(array $cookies, string $attemptId): string
    {
        foreach ($cookies as $cookie) {
            if ($cookie->attemptId === $attemptId) {
                return $cookie->browser;
            }
        }

        throw IntegrationAttemptRefused::browserMismatch();
    }

    public function name(): string
    {
        return self::PREFIX.$this->attemptId;
    }
}
