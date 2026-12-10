<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands\Settings;

use App\Records\Models\SettingsRecord;
use App\Settings\Commands\SetSetting\SetSettingCommand;
use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\Contracts\SettingsSource;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\Decimal;
use App\Settings\Enums\SettingsOutcome;
use App\Settings\Exceptions\SettingsConflict;
use App\Settings\Storage\EncodedEntry;
use App\Settings\Storage\EncodedValue;
use App\Support\Storage\SettingsDocument;
use Domain\Rules\RulesDomain;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\InstallsCommandModules;
use Tests\Deprecated\Support\Settings\ChangesReviewsSettings;
use Tests\Deprecated\Support\Settings\UsesReviewsSettings;
use Tests\Deprecated\TestCase;

/**
 * A value of each type and a choice of either kind change once, a stale revision is refused, and following the
 * default again removes only that setting's override and changes nothing where there is none.
 */
#[TestsCommand(SetSettingCommand::class)]
final class SetSettingTest extends TestCase
{
    use ChangesReviewsSettings;
    use CommitsHookRecords;
    use InstallsCommandModules;
    use UsesReviewsSettings;

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    private const array TABLES = ['settings_records'];

    private const string TITLE = 'Code reviews';

    public function test_a_yes_or_no_setting_changes_once(): void
    {
        $change = $this->runCommand($this->commands->boolean($this->reviews->notifyOwner, false, 0));
        $this->assertChange(
            SettingsOutcome::Changed,
            1,
            $change,
        );
        $runCommand = $this->runCommand($this->commands->boolean($this->reviews->notifyOwner, false, 1));
        $this->assertChange(
            SettingsOutcome::Unchanged,
            1,
            $runCommand,
        );

        $this->assertFalse($this->reviewGroup()->boolean($this->reviews->notifyOwner));
    }

    public function test_a_decimal_setting_changes_once(): void
    {
        $change = $this->runCommand($this->commands->decimal($this->reviews->weight, Decimal::parse('0.75'), 0));
        $this->assertChange(
            SettingsOutcome::Changed,
            1,
            $change,
        );
        $runCommand = $this->runCommand($this->commands->decimal($this->reviews->weight, Decimal::parse('0.75'), 1));
        $this->assertChange(
            SettingsOutcome::Unchanged,
            1,
            $runCommand,
        );

        $this->assertTrue($this->reviewGroup()->decimal($this->reviews->weight)->isEqualTo(Decimal::parse('0.75')));
    }

    public function test_an_integer_setting_changes_once(): void
    {
        $first = $this->runCommand($this->commands->integer($this->reviews->retryLimit, 4, 0));
        $again = $this->runCommand($this->commands->integer($this->reviews->retryLimit, 4, 1));

        $this->assertChange(SettingsOutcome::Changed, 1, $first);
        $this->assertChange(SettingsOutcome::Unchanged, 1, $again);

        $this->assertSame(4, $this->reviewGroup()->integer($this->reviews->retryLimit));
    }

    public function test_a_stale_revision_is_refused(): void
    {
        $this->runCommand($this->commands->integer($this->reviews->retryLimit, 4, 0));

        $this->assertRefused(SettingsConflict::class, $this->commands->integer($this->reviews->retryLimit, 5, 0));
    }

    public function test_a_text_setting_changes_once(): void
    {
        $change = $this->runCommand($this->commands->string($this->reviews->title, self::TITLE, 0));
        $this->assertChange(
            SettingsOutcome::Changed,
            1,
            $change,
        );

        $runCommand = $this->runCommand($this->commands->string($this->reviews->title, self::TITLE, 1));
        $this->assertChange(
            SettingsOutcome::Unchanged,
            1,
            $runCommand,
        );

        $this->assertSame(self::TITLE, $this->settings()->string($this->reviews->title));
    }

    public function test_a_numbered_choice_changes_once(): void
    {
        $change = $this->runCommand($this->commands->integerChoice($this->reviews->priority, 1, 0));
        $this->assertChange(
            SettingsOutcome::Changed,
            1,
            $change,
        );
        $runCommand = $this->runCommand($this->commands->integerChoice($this->reviews->priority, 1, 1));
        $this->assertChange(
            SettingsOutcome::Unchanged,
            1,
            $runCommand,
        );

        $this->assertSame(1, $this->settings()->choice($this->reviews->priority));
    }

    public function test_a_named_choice_changes_once(): void
    {
        $change = $this->runCommand($this->commands->stringChoice($this->reviews->summaryStyle, 'long', 0));
        $this->assertChange(
            SettingsOutcome::Changed,
            1,
            $change,
        );
        $runCommand = $this->runCommand($this->commands->stringChoice($this->reviews->summaryStyle, 'long', 1));
        $this->assertChange(
            SettingsOutcome::Unchanged,
            1,
            $runCommand,
        );

        $this->assertSame('long', $this->reviewGroup()->choice($this->reviews->summaryStyle));
    }

    public function test_resetting_one_invalid_override_removes_only_it_and_keeps_its_siblings_byte_for_byte(): void
    {
        $this->storeDirectly(fn (SettingsDocument $document) => $document
            ->withSetting(new EncodedEntry('retry_limit', EncodedValue::of('not a number')))
            ->withSetting(new EncodedEntry('weight', EncodedValue::of('0.75')))
            ->withSetting(new EncodedEntry('summary_style', EncodedValue::of([1, 2])))
            ->withSetting(new EncodedEntry('retired_key', EncodedValue::of(true))));

        $before = $this->storedText();

        $change = $this->runCommand($this->commands->reset($this->reviews->retryLimit, 1));
        $this->assertChange(
            SettingsOutcome::Changed,
            2,
            $change,
        );

        $expected = str_replace('{"key":"retry_limit","value":"not a number"},', '', $before);
        $this->assertSame(
            $expected,
            $this->storedText(),
        );
    }

    public function test_resetting_a_setting_without_an_override_changes_nothing(): void
    {
        $change = $this->runCommand($this->commands->reset($this->reviews->title, 0));
        $this->assertChange(
            SettingsOutcome::Unchanged,
            0,
            $change,
        );
    }

    private function assertChange(SettingsOutcome $outcome, int $revision, SettingsChange $change): void
    {
        $this->assertSame(['Reviews', $revision, $outcome], [$change->owner, $change->revision, $change->outcome]);
    }

    private function reviewGroup(): EnabledSettingsGroup
    {
        $this->app->forgetScopedInstances();
        $group = $this->app->make(SettingsSource::class)->group($this->reviews->review);
        $this->assertInstanceOf(EnabledSettingsGroup::class, $group);

        return $group;
    }

    private function settings(): SettingsSource
    {
        $this->app->forgetScopedInstances();

        return $this->app->make(SettingsSource::class);
    }

    private function storedText(): string
    {
        return (string) SettingsRecord::query()->where('owner', 'Reviews')->sole()->getRawOriginal('document');
    }
}
