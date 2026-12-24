<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\JournalLinks\Support\JournalName;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(JournalName::class)]
final class JournalNameTest extends EngineTestCase
{
    public function test_a_journal_is_called_what_its_setting_says_and_else_by_its_address(): void
    {
        $this->actor();

        config(['app.url' => 'https://journal.example']);

        $this->assertSame('journal.example', $this->app->make(JournalName::class)->value());

        $this->dispatch(new UpdateSettingCommand(JournalName::SETTING, ' Journal of [Ada] '));

        $this->assertSame('Journal of Ada', $this->app->make(JournalName::class)->value());
    }
}
