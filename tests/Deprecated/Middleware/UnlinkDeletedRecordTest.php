<?php

declare(strict_types=1);

namespace Tests\Deprecated\Middleware;

use App\Deprecated\Bus\Middleware\UnlinkDeletedRecord;
use App\Deprecated\Records\Models\Link;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Deprecated\Support\Bus\UsesRecordWrites;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\TestCase;

#[TestsMiddleware(UnlinkDeletedRecord::class)]
final class UnlinkDeletedRecordTest extends TestCase
{
    use UsesRecordWrites;

    public function test_it_removes_both_directions_of_a_deleted_records_links(): void
    {
        $this->journal->owner();
        $project = $this->journal->createProject('Work');
        $first = $this->classify('First', $project);
        $second = $this->classify('Second', $project);
        $third = $this->classify('Third', $project);
        $incoming = Link::createForModels($first, $second);
        $outgoing = Link::createForModels($second, $third);
        $kept = Link::createForModels($first, $third);

        $this->writeInsideCommand(function () use ($second): void {
            $second->delete();
        });
        $this->journal->asOwner(new ReadDispatchResultCommand('work'));

        $this->assertModelMissing($second);
        $this->assertModelMissing($incoming);
        $this->assertModelMissing($outgoing);
        $this->assertModelExists($kept);
    }
}
