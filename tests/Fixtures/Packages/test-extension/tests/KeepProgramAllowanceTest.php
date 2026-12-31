<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\TestExtension\Listeners\KeepProgramAllowance;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepProgramAllowance::class)]
final class KeepProgramAllowanceTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_it_keeps_the_user_who_switched_it_on_last_and_nobody_for_switching_it_off(): void
    {
        $first = $this->actor();

        $this->dispatch(new UpdateSettingCommand(KeepProgramAllowance::SETTING, false));
        $this->assertDatabaseCount('test_extension_program_allowances', 0);

        $this->dispatch(new UpdateSettingCommand(KeepProgramAllowance::SETTING, true));
        $this->assertDatabaseHas('test_extension_program_allowances', ['actor_id' => $first->actorId()]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
