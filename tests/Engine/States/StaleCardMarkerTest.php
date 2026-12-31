<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Publishing\Events\AgentPublicationVersionSelected;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Jobs\RenewStaleCards;
use App\Engine\States\Listeners\StaleCardMarker;
use App\Engine\States\Models\ToolCard;
use App\Engine\Updates\UpdateFolder;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(StaleCardMarker::class)]
#[WritesRecords('a card without the agent and the run it would come from')]
final class StaleCardMarkerTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_changed_setting_makes_every_card_stale(): void
    {
        $actor = $this->actor();

        Queue::fake([RenewStaleCards::class]);

        ToolCard::create($actor, new ToolCardData('run-1', []));

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::HOT_RELOAD, true));

        $this->assertTrue(ToolCard::query()->forActor($actor)->sole()->is_stale);
        Queue::assertPushed(RenewStaleCards::class);
    }

    public function test_the_card_of_an_agent_at_work_is_written_anew_at_once_after_a_change_of_that_agent(): void
    {
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'chat');

        $this->replaceCard($agent, new ToolCardData('earlier', []));

        Event::dispatch(new AgentPublicationVersionSelected($agent->actorId(), 1));

        $this->assertTrue(ToolCard::query()->forActor($agent)->sole()->holdsFor($run->id));
    }

    public function test_every_card_is_written_anew_after_a_change_for_all(): void
    {
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'chat');

        $this->replaceCard($agent, new ToolCardData('earlier', []));
        ToolCard::markStale();

        $this->app->call([new RenewStaleCards(), 'handle']);

        $this->assertTrue(ToolCard::query()->forActor($agent)->sole()->holdsFor($run->id));
    }

    public function test_a_change_of_one_agent_leaves_the_cards_of_the_others(): void
    {
        $changed = $this->actor();
        $other = $this->actor();

        ToolCard::create($changed, new ToolCardData('run-1', []));
        ToolCard::create($other, new ToolCardData('run-2', []));

        $this->dispatch(new MarkToolCardsStaleCommand(new Some($changed->actorId())));

        $this->assertTrue(ToolCard::query()->forActor($changed)->sole()->is_stale);
        $this->assertFalse(ToolCard::query()->forActor($other)->sole()->is_stale);
    }

    /**
     * Puts the card in the place of the one that was written for the run.
     */
    #[WritesRecords('the card of an earlier run, which only stays behind when an agent starts again')]
    private function replaceCard(Actor $agent, ToolCardData $card): void
    {
        ToolCard::query()->delete();

        ToolCard::create($agent, $card);
    }
}
