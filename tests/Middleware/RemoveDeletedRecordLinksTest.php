<?php

declare(strict_types=1);

namespace Tests\Middleware;

use App\Bus\Middleware\RemoveDeletedRecordLinks;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Models\Link;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Support\Bus\UsesRecordWrites;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\TestCase;

#[TestsMiddleware(RemoveDeletedRecordLinks::class)]
final class RemoveDeletedRecordLinksTest extends TestCase
{
    use UsesRecordWrites;

    public function test_it_removes_both_directions_of_a_deleted_records_links(): void
    {
        $this->journal->owner();
        $owner = ProjectOwner::ofProject($this->journal->createProject('Work')->id);
        $first = $this->createTask('First', $owner);
        $second = $this->createTask('Second', $owner);
        $third = $this->createTask('Third', $owner);
        $incoming = Link::createForModels($first, $second);
        $outgoing = Link::createForModels($second, $third);
        $kept = Link::createForModels($first, $third);

        $this->writeInsideCommand(fn () => $second->delete());
        $this->journal->asOwner(new ReadDispatchResultCommand('work'));

        $this->assertModelMissing($second);
        $this->assertModelMissing($incoming);
        $this->assertModelMissing($outgoing);
        $this->assertModelExists($kept);
    }
}
