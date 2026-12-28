<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Listeners\StaleCardMarker;
use App\Engine\States\Models\ToolCard;
use App\Engine\Updates\UpdateFolder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(StaleCardMarker::class)]
#[WritesRecords('a card without the agent and the run it would come from')]
final class StaleCardMarkerTest extends EngineTestCase
{
    public function test_a_changed_setting_makes_every_card_stale(): void
    {
        $actor = $this->actor();

        ToolCard::create($actor, new ToolCardData('run-1', []));

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::HOT_RELOAD, true));

        $this->assertTrue(ToolCard::query()->forActor($actor)->sole()->is_stale);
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
}
