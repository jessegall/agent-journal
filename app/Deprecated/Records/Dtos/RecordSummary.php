<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use App\Deprecated\Records\Dtos\RecordStanding;
use App\Deprecated\Records\Dtos\SummaryProgress;
use App\Deprecated\Records\Dtos\SummaryPeriod;
use App\Deprecated\Records\Dtos\SummaryPage;

/**
 * A record as a short card shows it anywhere: its title, where it stands, a few lines under it, how far it got, how
 * long it ran and the page that opens it. Its owner fills it with neutral values; whoever shows it decides the look.
 *
 * @deprecated
 */
final class RecordSummary extends Dto
{
    /**
     * @param  list<SummaryLine>  $lines
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $title,
        public readonly RecordStanding|null $standing = null,
        public readonly array $lines = [],
        public readonly SummaryProgress|null $progress = null,
        public readonly SummaryPeriod|null $period = null,
        public readonly SummaryPage|null $page = null,
    ) {}
}
