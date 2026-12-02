<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\States\Engine\Enums\ReportLineType;
use Spatie\LaravelData\Dto;

/**
 * One line a console command prints.
 */
final class ReportLine extends Dto
{
    public function __construct(public readonly ReportLineType $type, public readonly string $text) {}
}
