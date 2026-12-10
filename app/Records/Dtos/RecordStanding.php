<?php

declare(strict_types=1);

namespace App\Records\Dtos;

use App\Processes\Enums\Tone;
use Spatie\LaravelData\Dto;

/**
 * Where a record or one of its steps stands, as one word in a tone, such as Blocked in warn.
 *
 * @deprecated
 */
final class RecordStanding extends Dto
{
    public function __construct(public readonly string $word, public readonly Tone $tone) {}
}
