<?php

declare(strict_types=1);

namespace Tests\Engine\Settings;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Settings;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\States\MemoryRootState;

#[EngineTest(SettingType::class)]
final class SettingTypeTest extends EngineTestCase
{
    public function test_a_list_is_read_from_text_with_each_number_once_from_low_to_high(): void
    {
        $this->actor();

        $settings = $this->app->make(Settings::class);

        $this->assertSame([50, 80, 90], $settings->listOf(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS));

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS, '90, 40, 90'));

        $this->assertSame([40, 90], $settings->listOf(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS));
    }

    public function test_a_list_with_an_entry_that_is_no_whole_number_is_refused(): void
    {
        $this->actor();

        $this->expectException(SettingRefused::class);

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS, '50, most'));
    }
}
