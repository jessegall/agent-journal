<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use Illuminate\Http\Request;
use LogicException;

/**
 * A mistake of a developer: a request that needs the password but cannot wait for it.
 */
final class RequestUnkeepable extends LogicException
{
    /**
     * Refuses a request that only reads, as each reload of an open page would ask again.
     */
    public static function read(Request $request): self
    {
        return new self("{$request->path()} only reads, and only a request that changes something asks for the password.");
    }

    /**
     * Refuses a request whose action has no name for the dialog.
     */
    public static function unnamed(Request $request): self
    {
        return new self("{$request->path()} asks for the password without a name: give it RequirePassword::named().");
    }

    /**
     * Refuses a request with files, which are not kept.
     */
    public static function withFiles(Request $request): self
    {
        return new self("{$request->path()} sends files, and a request with files cannot wait for the password.");
    }
}
