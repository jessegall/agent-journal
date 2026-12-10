<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\States\Contracts\StateBuilder;
use App\Deprecated\States\StartPayloads\InboxReading;
use Domain\Chat\Commands\PresentProcessCard\PresentProcessCardCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A run's card shows the presentation it is given, with what the run holds now.
 */
#[TestsCommand(PresentProcessCardCommand::class)]
final class PresentProcessCardTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [
        'agent_stacks',
        'chat_activity_marks',
        'chat_messages',
        'dock_entries',
        'inbox_members',
        'message_handlings',
        'message_reads',
        'messages',
        'pending_fact_deliveries',
        'process_cards',
        'process_runs',
        'shell_receipts',
    ];

    public function test_the_card_shows_the_presentation_it_is_given(): void
    {
        $this->journal->owner()->agent('Builder');
        $owner = $this->journal->actorCalled('Owner');
        $builder = $this->journal->actorCalled('Builder');
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand([$owner, $builder]))->get()->id;
        $this->journal->actAs('Owner')->run(new SendMessageCommand($chat, 'Build the viewer.'));
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($chat, $builder->actorId()));
        $this->journal->pushState('Builder', $reading);
        $run = $this->journal->actAs('Builder')->createProcessRun('Build', 'sleep 60');

        $this->journal->asSystem(new PresentProcessCardCommand($run->id, RunPresentation::Lost));

        $this->assertSame(RunPresentation::Lost, ProcessCard::query()->findOrFail($run->id)->presentation);
    }
}
