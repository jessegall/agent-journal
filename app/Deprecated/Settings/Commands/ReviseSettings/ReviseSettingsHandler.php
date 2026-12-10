<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Commands\ReviseSettings;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Http\Navigation\Contracts\GroupDeclaration;
use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Resolvers\Records\SettingsRecordResolver;
use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\DisabledSettingsGroup;
use App\Deprecated\Settings\Enums\SettingsOutcome;
use App\Deprecated\Settings\Enums\SettingTarget;
use App\Deprecated\Settings\Events\SettingsChanged;
use App\Deprecated\Settings\Exceptions\SettingDisabled;
use App\Deprecated\Settings\Exceptions\SettingsConflict;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Settings\Storage\EncodedEntry;
use App\Deprecated\Settings\StoredSettingSet;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Storage\SettingsDocument;
use Generator;
use PhpOption\Option;
use App\Deprecated\Settings\Commands\ReviseSettings\ReviseSettingsCommand;

/**
 * Locks the owner's settings, made on first use, checks the revision the caller saw, and stores the one setting or
 * switch as the next revision; a value already stored changes nothing.
 *
 * @deprecated
 */
final readonly class ReviseSettingsHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  SettingsRecordResolver<Option<SettingsRecord>>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private SettingsRecordResolver $record,

        // ----------[ Dependencies ]----------

        private SettingRegistry $registry,
        private SettingCodec $codec,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, SettingsChange>
     *
     * @throws SettingsConflict when the settings moved on since the caller read them
     * @throws SettingDisabled when the setting's group is switched off
     */
    public function handle(ReviseSettingsCommand $command): Generator
    {
        $owner = $command->owner;

        $record = $this->lockedRecordOf($command);

        $this->assertRevisable($record, $command);

        if ($this->isStored($record, $command)) {
            return SettingsChange::changeOf($record, SettingsOutcome::Unchanged);
        }

        $this->revise($record, $command);

        yield $this->afterCommit(new SettingsChanged(
            $owner,
            $command->target,
            $command->key,
            $record->revision,
        ));

        return SettingsChange::changeOf($record, SettingsOutcome::Changed);
    }

    /**
     * Refuses a revision made against another one, and a change inside a switched-off group.
     */
    private function assertRevisable(SettingsRecord $record, ReviseSettingsCommand $command): void
    {
        $this->assertRevision($record, $command);
        $this->assertGroupEnabled($record, $command);
    }

    /**
     * Stores the next revision; RefreshJournalSettings rebinds the settings once it is raised.
     */
    private function revise(SettingsRecord $record, ReviseSettingsCommand $command): void
    {
        $document = $this->documentAfter($record, $command);

        $record->revise($document);
    }

    /**
     * The owner's settings, made on first use and locked for the change.
     */
    private function lockedRecordOf(ReviseSettingsCommand $command): SettingsRecord
    {
        $existing = $this->record->ownedBy($command->owner)->resolve();

        return $existing->getOrCall(fn (): SettingsRecord => SettingsRecord::create($command->owner));
    }

    /**
     * @throws SettingsConflict
     */
    private function assertRevision(SettingsRecord $record, ReviseSettingsCommand $command): void
    {
        $expected = $command->expectedRevision;

        if ($this->hasStaleRevision($record, $expected)) {
            throw SettingsConflict::for($command->owner, $command->key, $expected, $record->revision);
        }
    }

    /**
     * @throws SettingDisabled
     */
    private function assertGroupEnabled(SettingsRecord $record, ReviseSettingsCommand $command): void
    {
        if ($command->target !== SettingTarget::Setting) {
            return;
        }

        $key = $command->key;
        $recordOwner = $record->owner;
        $setting = $this->registry->settingAt($command->owner, $key);
        $group = $this->registry->groupOf($setting);

        if (! $this->isToggleGroup($group)) {
            return;
        }

        $stored = new StoredSettingSet(
            $recordOwner,
            $record->revision,
            $record->document,
            $this->codec,
            $this->registry,
        );

        if ($this->isGroupDisabled($stored, $group)) {
            throw SettingDisabled::for($recordOwner, $key, $group->key);
        }
    }

    private function hasStaleRevision(SettingsRecord $record, int $expected): bool
    {
        return $record->revision !== $expected;
    }

    /** @phpstan-assert-if-true ToggleGroup $group */
    private function isToggleGroup(GroupDeclaration $group): bool
    {
        return $group instanceof ToggleGroup;
    }

    private function isGroupDisabled(StoredSettingSet $stored, ToggleGroup $group): bool
    {
        return $stored->group($group) instanceof DisabledSettingsGroup;
    }

    /**
     * Whether the record already holds what the command stores: the same value, or no value when it clears one.
     */
    private function isStored(SettingsRecord $record, ReviseSettingsCommand $command): bool
    {
        $entry = $this->entryOf($record->document, $command);
        $value = $command->value;

        if ($value === null) {
            return $entry->isEmpty();
        }

        return $entry->filter(static fn (EncodedEntry $stored) => $stored->value->equals($value))->isDefined();
    }

    /**
     * @return Option<EncodedEntry>
     */
    private function entryOf(SettingsDocument $document, ReviseSettingsCommand $command): Option
    {
        $key = $command->key;

        if ($command->target === SettingTarget::Setting) {
            return $document->setting($key);
        }

        return $document->toggle($key);
    }

    private function documentAfter(SettingsRecord $record, ReviseSettingsCommand $command): SettingsDocument
    {
        $document = $record->document;
        $key = $command->key;
        $value = $command->value;
        $isSetting = $command->target === SettingTarget::Setting;

        if ($value === null) {
            if ($isSetting) {
                return $document->withoutSetting($key);
            }

            return $document->withoutToggle($key);
        }

        $entry = new EncodedEntry($key, $value);

        if ($isSetting) {
            return $document->withSetting($entry);
        }

        return $document->withToggle($entry);
    }
}
