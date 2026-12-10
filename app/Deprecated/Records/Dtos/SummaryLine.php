<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Records\Dtos\RecordStanding;

/**
 * One line under a summary's title, kept under its key, such as who holds a task, with where it stands when the line is
 * a step.
 *
 * @deprecated
 */
final class SummaryLine extends Dto
{
    public function __construct(
        public readonly string $key,
        public readonly string $text,
        public readonly RecordStanding|null $standing = null,
    ) {}
}
