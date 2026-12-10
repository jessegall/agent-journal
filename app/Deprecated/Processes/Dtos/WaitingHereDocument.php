<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A here-document whose body the lexer reads after the line that names it: the token index of its redirect, and
 * whether its body strips leading tabs (<<-).
 *
 * @deprecated
 */
final class WaitingHereDocument extends Dto
{
    public function __construct(public readonly int $redirect, public readonly bool $stripsTabs) {}
}
