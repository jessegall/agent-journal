<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Docking;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Contracts\SummaryProvider;
use App\Deprecated\Records\Dtos\RecordSummary;
use App\Deprecated\Support\IdList;

/**
 * Summarizes fixture records: every id exists, every viewer may read it, and each is titled by its id.
 */
final readonly class FixtureSummaryWriter implements SummaryProvider
{
    public function icon(): Icon
    {
        return Icon::File;
    }

    public function requireReadable(string $id): RecordSummary
    {
        return new RecordSummary($id, $id);
    }

    public function visibleSummaries(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return array_map(fn (string $id) => new RecordSummary($id, $id), $flatIds);
    }
}
