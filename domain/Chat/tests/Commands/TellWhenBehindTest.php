<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\LetSubagentsReadOutside\LetSubagentsReadOutsideCommand;
use Domain\Chat\Commands\TellWhenBehind\TellWhenBehindCommand;
use Domain\Chat\Events\ChatSettingsUpdated;
use Domain\Chat\Models\ChatSettings;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(TellWhenBehindCommand::class)]
final class TellWhenBehindTest extends EngineTestCase
{
    public function test_the_setting_is_kept_beside_the_others_of_the_chat(): void
    {
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()])->id;

        $this->assertTrue(ChatSettings::ofChat($chatId)->tells_when_behind);

        $this->dispatch(new LetSubagentsReadOutsideCommand($chatId, true));
        $this->recordEvents();
        $this->dispatch(new TellWhenBehindCommand($chatId, false));

        $settings = ChatSettings::ofChat($chatId);

        $this->assertFalse($settings->tells_when_behind);
        $this->assertTrue($settings->lets_subagents_read_outside);
        $this->assertRaised(ChatSettingsUpdated::class);
    }
}
