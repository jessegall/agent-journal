<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Contracts;

use App\Deprecated\Drivers\Contracts\SignInProtocol;
/**
 * A sign-in by a secret the owner pastes, such as a setup token or an API key.
 *
 * @deprecated
 */
interface PastedSignIn extends SignInProtocol
{
    /**
     * The files the account's folder holds for the pasted secret, bytes by file name.
     *
     * @return array<string, string>
     */
    public function loginFilesOf(string $secret): array;
}
