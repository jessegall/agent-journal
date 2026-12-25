<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(TagRecordsCommand::class)]
final class TagRecordsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTags;

    public function test_spellings_of_one_name_are_one_tag_which_keeps_the_first(): void
    {
        $this->actor();

        $first = $this->tag('Front end', $this->task());

        foreach (['front-end', 'FRONTEND', 'front_end'] as $spelling) {
            $this->assertSame($first->id, $this->tag($spelling, $this->task())->id);
        }

        $tag = Tag::query()->sole();

        $this->assertSame('Front end', $tag->name);
        $this->assertSame(4, $tag->taggedRecords()->count());
    }

    public function test_a_record_has_a_tag_once_and_an_agent_puts_one_on_a_record_of_another(): void
    {
        $user = $this->actor();
        $task = $this->task();
        $document = $this->document();

        $this->tag('stock', $task);

        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->tag('stock', $task, $document));

        $tag = Tag::query()->sole();

        $this->assertSame(2, $tag->taggedRecords()->count());
        $this->assertSame($user->actorId(), $tag->actor_id);
    }

    public function test_a_record_that_takes_no_tags_or_is_gone_leaves_all_of_them_without(): void
    {
        $user = $this->actor();
        $gone = 'task:'.Str::lower((string) Str::ulid());

        foreach (["user:{$user->actorId()}", $gone] as $refused) {
            $this->assertThrows(fn () => $this->tag('stock', $this->task(), $refused), TagRefused::class);
        }

        $this->assertDatabaseCount('tags', 0);
    }

    public function test_a_name_needs_a_letter_or_a_digit_and_a_record_takes_ten_tags(): void
    {
        $this->actor();

        $task = $this->task();

        $this->assertThrows(fn () => $this->tag('- -', $task), TagRefused::class);

        foreach (range(1, 10) as $number) {
            $this->tag("subject {$number}", $task);
        }

        $this->tag('subject 1', $task);

        $this->assertThrows(fn () => $this->tag('one more', $task), TagRefused::class);
    }
}
