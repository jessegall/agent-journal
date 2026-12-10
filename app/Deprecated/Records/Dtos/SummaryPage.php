<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The declared page that opens a record, by its full name and the one argument it takes, such as plans.plan with plan
 * 12; it is offered only to a viewer who may open it.
 *
 * @deprecated
 */
final class SummaryPage extends Dto
{
    public function __construct(
        public readonly string $page,
        public readonly string $argument,
        public readonly string $value,
    ) {}
}
