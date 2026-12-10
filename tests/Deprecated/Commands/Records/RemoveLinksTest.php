<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Records;

use App\Deprecated\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Deprecated\Records\Commands\RemoveLinks\RemoveLinksCommand;
use App\Deprecated\Records\Dtos\RecordPair;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The links named are removed; a link already gone is passed over.
 */
#[TestsCommand(RemoveLinksCommand::class)]
final class RemoveLinksTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_named_links_are_removed(): void
    {
        $owner = $this->journal->owner();
        $first = RecordIdentity::of($owner->agent('Reader')->agentCalled('Reader'));
        $second = RecordIdentity::of($owner->agent('Writer')->agentCalled('Writer'));
        $this->journal->asOwner(new LinkRecordsCommand(new RecordPair($first, $second)));
        $linkId = Link::query()->sole()->id;

        $this->journal->asSystem(new RemoveLinksCommand([$linkId, '01jr0nmissinglink00000000a']));

        $this->assertSame(0, Link::query()->count());
    }
}
