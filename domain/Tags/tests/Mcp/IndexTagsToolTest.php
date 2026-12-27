<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Http\Filters\TagListFilter;
use Domain\Tags\Mcp\Tools\IndexTagsTool;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexTagsTool::class)]
final class IndexTagsToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTags;

    public function test_the_most_used_come_first_with_their_counts_and_a_hidden_record_shows_in_none(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();
        $hidden = $this->bookmarkReference(title: 'Pay');

        $this->tag('prices', $bookmark);
        $this->tag('stock', $bookmark, $this->bookmarkReference(), $hidden);
        $this->tag('salary', $hidden);

        $this->hideBookmark($hidden);

        $this->asActor($this->agentActor(), function (): void {
            JournalServer::tool(IndexTagsTool::class, [])
                ->assertSee(['[{"tag":"stock","records":2},{"tag":"prices","records":1}]', '"total":2'])
                ->assertDontSee('salary');

            JournalServer::tool(IndexTagsTool::class, ['filter' => TagListFilter::Once->value])
                ->assertSee('"items":[{"tag":"prices","records":1}]');
        });
    }
}
