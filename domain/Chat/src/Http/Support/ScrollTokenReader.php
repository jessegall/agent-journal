<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;

/**
 * Reads the encrypted tokens a page sends back for its scrolled lists: what a token holds, or why it could not be read.
 *
 * @deprecated
 */
final readonly class ScrollTokenReader
{
    public function __construct(private Encrypter $encryption) {}

    public function read(string $token): mixed
    {
        try {
            return $this->encryption->decrypt($token);
        } catch (DecryptException $unreadable) {
            return $unreadable;
        }
    }
}
