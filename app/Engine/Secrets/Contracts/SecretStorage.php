<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Contracts;

use App\Engine\Secrets\Exceptions\SecretKeyMissing;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;

/**
 * Keeps a secret, such as a token, out of the database and the logs: it seals the value and gives back a reference,
 * opens a reference for its owner, and erases it. Every domain that holds a secret keeps only the reference.
 */
interface SecretStorage
{
    /**
     * Seals the secret for its owner and gives back the reference that names it.
     *
     * @param  string  $secret
     * @param  string  $owner
     * @return string
     *
     * @throws SecretKeyMissing
     * @throws SecretServiceUnreachable
     */
    public function seal(#[\SensitiveParameter] string $secret, string $owner): string;

    /**
     * The secret the reference names, opened for the owner it was sealed for.
     *
     * @param  string  $reference
     * @param  string  $owner
     * @return string
     *
     * @throws SecretUnreadable
     * @throws SecretServiceUnreachable
     */
    public function open(string $reference, string $owner): string;

    /**
     * Erases the secret the reference names; a reference already gone is fine.
     *
     * @param  string  $reference
     *
     * @throws SecretServiceUnreachable
     */
    public function erase(string $reference): void;
}
