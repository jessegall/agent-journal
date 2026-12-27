<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Mcp\Tools\AddTagsTool;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddTagsTool::class)]
final class AddTagsToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTags;

    public function test_an_agent_tags_eight_records_in_one_call_and_reads_which_tags_are_new(): void
    {
        $this->actor();

        $bookmarks = array_map(fn (int $number): string => $this->bookmarkReference("Part {$number}"), range(1, 8));

        $this->tag('stock', $bookmarks[0]);

        $this->asActor($this->agentActor(), function () use ($bookmarks): void {
            JournalServer::tool(AddTagsTool::class, [
                'records' => $bookmarks,
                'names' => ['Stock', 'domain apis'],
            ])->assertSee(['"tags":["stock","domain apis"]', '"newTags":["domain apis"]']);
        });

        foreach (['stock', 'domain apis'] as $name) {
            $this->assertSame(8, Tag::query()->named($name)->sole()->taggedRecords()->count());
        }
    }

    public function test_another_form_of_a_tag_is_refused_with_that_tag_until_the_agent_says_it_is_new(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();

        $this->tag('refactor', $bookmark, $this->bookmarkReference());

        $arguments = [
            'records' => [$bookmark],
            'names' => ['refactoring'],
        ];

        JournalServer::tool(AddTagsTool::class, $arguments)->assertHasErrors([
            trans_choice('tags.refused.close_to', 2, ['name' => 'refactor']),
            __('tags.prompts.refused.close_to'),
        ]);

        $this->assertDatabaseCount('tags', 1);

        JournalServer::tool(AddTagsTool::class, [
            ...$arguments,
            'isNew' => true,
        ])->assertSee('"newTags":["refactoring"]');

        $this->assertDatabaseCount('tags', 2);
    }

    public function test_a_tag_the_agent_does_not_find_is_never_named(): void
    {
        $this->actor();

        $otherBookmark = $this->bookmarkReference();

        $this->tag('salary', $otherBookmark);

        $this->hideBookmark($otherBookmark);

        $agent = $this->agentActor();

        $this->asActor($agent, function (): void {
            $bookmark = $this->bookmarkReference();

            JournalServer::tool(AddTagsTool::class, [
                'records' => [$bookmark],
                'names' => ['salary', 'salarys'],
            ])->assertSee('"newTags":["salary","salarys"]');
        });
    }
}
