<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\InstallationName;
use Domain\JournalLinks\Support\JournalName;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalName::class)]
final class JournalNameTest extends EngineTestCase
{
    public function test_a_journal_is_called_by_its_name_and_one_without_a_name_by_its_address(): void
    {
        $this->actor();

        config([
            'app.url' => 'https://journal.example',
            'app.name' => InstallationName::unnamed(),
        ]);

        $this->assertSame('journal.example', $this->app->make(JournalName::class)->value());

        $this->dispatch(new UpdateSettingCommand(InstallationName::SETTING, ' Journal of [Ada] '));

        $this->assertSame('Journal of Ada', $this->app->make(JournalName::class)->value());
    }
}
