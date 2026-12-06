<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Docking;

use App\Http\Navigation\Enums\Icon;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;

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

    public function ownerOf(string $id): ProjectOwner
    {
        return ProjectOwner::global();
    }

    public function visibleSummaries(array $ids): array
    {
        return array_map(fn (string $id) => new RecordSummary($id, $id), $ids);
    }
}
