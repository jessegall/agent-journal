<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Messages\Exceptions\InboxUnavailable;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\ChatCandidatesData;
use Domain\Chat\Data\ChatInput;
use Domain\Chat\Http\Loaders\ChatCandidatesLoader;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * The users the manager of a chat may add: never one already in it and at most the limit, whatever the chat's size; a
 * viewer who does not manage the chat is refused.
 */
#[TestsMachinery(ChatCandidatesLoader::class)]
final class ChatCandidatesLoaderTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Inboxes open with repeatable read, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_the_editor_of_a_chat_reads_who_can_join_it(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->actAs('Owner');
        $chat = $this->startTeam();

        $candidates = $this->read($chat)->toArray()['candidates'];

        $this->assertLessThanOrEqual(ChatCandidatesLoader::CANDIDATE_LIMIT, count($candidates));
        $this->assertNotContains($this->journal->actorCalled('Sam')->text(), array_column($candidates, 'actor'));
    }

    public function test_a_chat_of_two_is_managed_like_any_other(): void
    {
        $this->journal->owner()->agent('Planner');

        $chat = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner')
            ->pairChatOf('Owner', 'Planner');

        $this->journal->actAs('Owner');

        $this->assertLessThanOrEqual(ChatCandidatesLoader::CANDIDATE_LIMIT, count($this->read($chat->id)->candidates));
    }

    public function test_an_inbox_member_who_does_not_edit_the_chat_is_refused(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->actAs('Owner');
        $chat = $this->startTeam();
        $this->journal->actAsInboxMember('Sam');

        $this->expectException(InboxUnavailable::class);

        $this->read($chat);
    }

    private function startTeam(): string
    {
        $members = [
            $this->journal->actorCalled('Owner'),
            $this->journal->actorCalled('Sam'),
        ];

        return $this->journal->run(new StartChatCommand($members, 'Team'))->get()->id;
    }

    private function read(string $inboxId): ChatCandidatesData
    {
        return $this->app->make(ChatCandidatesLoader::class)(ChatInput::validateAndCreate(['inboxId' => $inboxId]));
    }
}
