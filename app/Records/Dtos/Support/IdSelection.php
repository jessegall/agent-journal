<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

/**
 * The record a caller asks for, by its id.
 */
final readonly class IdSelection
{
    public function __construct(public string $id) {}
}
