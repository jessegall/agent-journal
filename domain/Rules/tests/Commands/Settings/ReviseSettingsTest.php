<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands\Settings;

use App\Settings\Commands\ReviseSettings\ReviseSettingsCommand;
use App\Settings\Data\SettingsChange;
use App\Settings\Enums\SettingsOutcome;
use App\Settings\Enums\SettingTarget;
use App\Settings\Exceptions\SettingDisabled;
use App\Settings\Exceptions\SettingsConflict;
use App\Settings\Storage\EncodedValue;
use Domain\Rules\RulesDomain;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\InstallsCommandModules;
use Tests\Deprecated\Support\Settings\ChangesReviewsSettings;
use Tests\Deprecated\Support\Settings\UsesReviewsSettings;
use Tests\Deprecated\TestCase;

/**
 * A setting stored once is the next revision and stored again changes nothing; clearing it is a revision of its own;
 * a group switch is stored the same way; a stale revision and a setting in a switched-off group are refused.
 */
#[TestsCommand(ReviseSettingsCommand::class)]
final class ReviseSettingsTest extends TestCase
{
    use ChangesReviewsSettings;
    use CommitsHookRecords;
    use InstallsCommandModules;
    use UsesReviewsSettings;

    /**
     * The bus commits the settings commands for real, so this table is emptied around each test.
     */
    private const array TABLES = ['settings_records'];

    /**
     * Rules, which the Notes test module requires.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    public function test_a_setting_is_stored_once_and_again_changes_nothing(): void
    {
        $first = $this->runCommand($this->retryLimit(0, EncodedValue::of(4)));
        $again = $this->runCommand($this->retryLimit(1, EncodedValue::of(4)));

        $this->assertOutcome(SettingsOutcome::Changed, 1, $first);
        $this->assertOutcome(SettingsOutcome::Unchanged, 1, $again);
    }

    public function test_clearing_a_setting_is_a_revision_and_clearing_it_again_is_not(): void
    {
        $this->runCommand($this->retryLimit(0, EncodedValue::of(4)));

        $cleared = $this->runCommand($this->retryLimit(1));
        $again = $this->runCommand($this->retryLimit(2));

        $this->assertOutcome(SettingsOutcome::Changed, 2, $cleared);
        $this->assertOutcome(SettingsOutcome::Unchanged, 2, $again);
    }

    public function test_a_group_switch_is_stored(): void
    {
        $switched = $this->runCommand($this->switchOff(0));

        $this->assertOutcome(SettingsOutcome::Changed, 1, $switched);
    }

    public function test_a_stale_revision_is_refused(): void
    {
        $this->runCommand($this->retryLimit(0, EncodedValue::of(4)));

        $this->assertRefused(SettingsConflict::class, $this->retryLimit(0, EncodedValue::of(5)));
    }

    public function test_a_setting_in_a_switched_off_group_is_refused(): void
    {
        $this->runCommand($this->switchOff(0));

        $this->assertRefused(SettingDisabled::class, $this->retryLimit(1, EncodedValue::of(4)));
    }

    private function retryLimit(int $revision, EncodedValue|null $value = null): ReviseSettingsCommand
    {
        $key = $this->reviews->retryLimit->key();

        return new ReviseSettingsCommand(SettingTarget::Setting, 'Reviews', $key, $revision, $value);
    }

    private function switchOff(int $revision): ReviseSettingsCommand
    {
        $key = $this->reviews->review->key;

        return new ReviseSettingsCommand(SettingTarget::Group, 'Reviews', $key, $revision, EncodedValue::of(false));
    }

    private function assertOutcome(SettingsOutcome $outcome, int $revision, SettingsChange $change): void
    {
        $this->assertSame(['Reviews', $revision, $outcome], [$change->owner, $change->revision, $change->outcome]);
    }
}
