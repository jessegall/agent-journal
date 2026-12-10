<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos\Support;

/**
 * The user a caller asks for by their email address.
 *
 * @deprecated
 */
final readonly class EmailSelection
{
    public function __construct(public string $email) {}
}
