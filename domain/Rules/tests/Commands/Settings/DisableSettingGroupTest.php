<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands\Settings;

use App\Settings\Commands\DisableSettingGroup\DisableSettingGroupCommand;
use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\Data\SettingsChange;
use App\Settings\DisabledSettingsGroup;
use App\Settings\Enums\SettingsOutcome;
use App\Settings\Exceptions\SettingsConflict;
use Domain\Rules\RulesDomain;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\InstallsCommandModules;
use Tests\Support\Settings\ChangesReviewsSettings;
use Tests\Support\Settings\UsesReviewsSettings;
use Tests\TestCase;

/**
 * Switching a group off once changes it, switching it off again changes nothing, and a stale revision is refused.
 */
#[TestsCommand(DisableSettingGroupCommand::class)]
final class DisableSettingGroupTest extends TestCase
{
    use ChangesReviewsSettings;
    use CommitsHookRecords;
    use InstallsCommandModules;
    use UsesReviewsSettings;

    /**
     * Rules, which the Notes test module requires.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    /**
     * The bus commits the settings commands for real, so this table is emptied around each test.
     */
    private const array TABLES = ['settings_records'];

    public function test_a_group_is_switched_off_once(): void
    {
        $first = $this->runCommand($this->commands->disable($this->reviews->review, 0));
        $again = $this->runCommand($this->commands->disable($this->reviews->review, 1));

        $this->assertChange(SettingsOutcome::Changed, 1, $first);
        $this->assertChange(SettingsOutcome::Unchanged, 1, $again);

        $this->app->forgetScopedInstances();
        $group = $this->app->make(SettingsRepository::class)->group($this->reviews->review);
        $this->assertInstanceOf(DisabledSettingsGroup::class, $group);
    }

    public function test_a_stale_revision_is_refused(): void
    {
        $this->runCommand($this->commands->integer($this->reviews->retryLimit, 4, 0));

        $this->assertRefused(SettingsConflict::class, $this->commands->disable($this->reviews->review, 0));
    }

    private function assertChange(SettingsOutcome $outcome, int $revision, SettingsChange $change): void
    {
        $this->assertSame(['Reviews', $revision, $outcome], [$change->owner, $change->revision, $change->outcome]);
    }

    private function reviewGroup(): EnabledSettingsGroup
    {
        $this->app->forgetScopedInstances();
        $group = $this->app->make(SettingsRepository::class)->group($this->reviews->review);
        $this->assertInstanceOf(EnabledSettingsGroup::class, $group);

        return $group;
    }
}
