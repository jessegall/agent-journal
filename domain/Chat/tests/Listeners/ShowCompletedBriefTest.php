<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use Domain\Chat\Entries\ReportedRecordReader;
use Domain\Chat\Listeners\ShowCompletedBrief;
use Domain\Core\Agents\Events\BriefCompleted;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowCompletedBrief::class)]
final class ShowCompletedBriefTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsInbox;

    public function test_the_line_names_the_record_until_the_record_is_gone(): void
    {
        $user = $this->actor();
        $account = $this->codexAccount('Agents');
        $parent = $this->agentOn($account);
        $child = $this->agentOn($account);
        $chat = $this->openInbox('Totals', [$user, $parent, $child]);
        $record = $this->openInbox('Ledger', [$user, $child]);
        $completed = new BriefCompleted(
            $child->actorId(),
            $parent->actorId(),
            $chat->id,
            'brief',
            new RecordReference('inbox', $record->id),
        );

        $this->app->make(ShowCompletedBrief::class)->handle($completed);
        $named = $this->lineOf($chat->id);
        $this->dispatch(new DeleteInboxCommand($record->id));
        $gone = $this->lineOf($chat->id);

        $this->assertStringContainsString('Ledger', $named['text']);
        $this->assertStringNotContainsString('Ledger', json_encode($gone, JSON_THROW_ON_ERROR));
        $this->assertNull($gone['change']['action']);
    }

    public function test_a_reader_whose_access_is_taken_away_gets_no_name(): void
    {
        $this->actor();
        $account = $this->codexAccount('Agents');
        $reader = $this->agentOn($account);
        $record = $this->openInbox('Ledger', [$this->newActor(), $reader]);
        $references = [new RecordReference('inbox', $record->id)];
        $names = fn (): array => $this->app->make(ReportedRecordReader::class)
            ->namedFor($references, [$reader->actorId()])[$reader->actorId()];

        $before = $names();
        $this->dispatch(new RemoveInboxMemberCommand($record->id, $reader->actorId()));
        $after = $names();

        $this->assertCount(1, $before);
        $this->assertSame([], $after);
    }

    /**
     * The one line of the chat as the signed-in user is shown it.
     *
     * @return array<string, mixed>
     */
    private function lineOf(string $chatId): array
    {
        $items = $this->get("/chats/{$chatId}")->inertiaProps('entries.items');

        return array_values(array_filter($items, static fn (array $item): bool => $item['type'] === 'agent-change'))[0];
    }
}
