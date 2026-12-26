<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Listeners\StaleCardMarker;
use App\Engine\States\Models\ToolCard;
use App\Engine\States\ToolCardReader;
use App\Engine\Updates\UpdateFolder;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[ListenerTest(StaleCardMarker::class)]
#[WritesRecords('a card without the agent and the run it would come from')]
final class StaleCardMarkerTest extends EngineTestCase
{
    public function test_a_changed_setting_makes_every_card_stale(): void
    {
        $this->dispatch(new UpdateSettingCommand(ToolCardReader::SETTING, true));

        $actor = $this->actor();

        ToolCard::create($actor, new ToolCardData('run-1', []));

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::HOT_RELOAD, true));

        $this->assertTrue(ToolCard::query()->forActor($actor)->sole()->is_stale);
    }

    public function test_nothing_is_marked_while_no_answers_are_prepared(): void
    {
        $actor = $this->actor();

        ToolCard::create($actor, new ToolCardData('run-1', []));

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::HOT_RELOAD, true));

        $this->assertFalse(ToolCard::query()->forActor($actor)->sole()->is_stale);
    }
}
