<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Exceptions;

use Illuminate\Http\Response;
use RuntimeException;

/**
 * An address a script on the owner's machine fetches that names nothing the journal serves now: the script reads an
 * empty not-found answer that no cache keeps.
 *
 * @deprecated
 */
final class ConnectionAddressMissing extends RuntimeException
{
    public static function terminalBundle(string $digest): self
    {
        return new self("The journal serves no terminal bundle with digest {$digest}.");
    }

    public static function oneTimeCode(): self
    {
        return new self('Nothing waits on that one-time code.');
    }

    public function render(): Response
    {
        return new Response('', Response::HTTP_NOT_FOUND, ['Cache-Control' => 'no-store']);
    }
}
