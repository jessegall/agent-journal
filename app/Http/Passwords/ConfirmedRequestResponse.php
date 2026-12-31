<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use Illuminate\Http\Response;

/**
 * The empty answer to a right password, which hands on the request that now goes on.
 */
final class ConfirmedRequestResponse extends Response
{
    public function __construct(public readonly KeptRequestData $kept)
    {
        parent::__construct(status: self::HTTP_NO_CONTENT);
    }
}
