<?php

declare(strict_types=1);

namespace App\Settings\Setting;

use App\Bus\Contracts\CommandTransaction;
use App\Bus\Exceptions\CommandTransactionMissing;
use App\Bus\Results\ResultFrameFactory;
use App\Http\Navigation\Contracts\GroupDeclaration;
use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\SettingsRecordResolver;
use App\Settings\Contracts\Setting;
use App\Settings\Data\SettingsChange;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\DisabledSettingsGroup;
use App\Settings\Enums\SettingsOutcome;
use App\Settings\Enums\SettingTarget;
use App\Settings\Events\SettingsChanged;
use App\Settings\Exceptions\SettingDisabled;
use App\Settings\Exceptions\SettingsConflict;
use App\Settings\Exceptions\SettingStorageInvalid;
use App\Settings\Repositories\SettingsRepository;
use App\Settings\Storage\EncodedEntry;
use App\Settings\Storage\EncodedValue;
use App\Settings\StoredSettingSet;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Storage\SettingsDocument;

/**
 * Changes one owner's stored settings inside the running bus command: it makes the owner's record when there is none,
 * locks it, refuses a stale revision, and stores a change as exactly one new revision. Whoever calls it has checked
 * access and the value already.
 *
 * @internal
 */
final readonly class SettingsWriter
{
    /**
     * @param  SettingsRecordResolver<SettingsRecord>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SettingsRecordResolver $record,

        // ----------[ Dependencies ]----------

        private CommandTransaction $transaction,
        private SettingRegistry $registry,
        private SettingCodec $codec,
        private SettingsRepository $resolver,
        private ResultFrameFactory $replies,

    ) {}

    /**
     * Stores the value as the setting's override; the same encoding already stored changes nothing.
     *
     * @throws CommandTransactionMissing
     * @throws SettingsConflict
     * @throws SettingDisabled
     * @throws SettingStorageInvalid
     */
    public function setValue(Setting $setting, EncodedValue $encodedSetting, int $expectedRevision): SettingsChange
    {
        $owner = $this->registry->ownerOf($setting)->owner;
        $record = $this->lockedRecord($owner, $setting->key(), $expectedRevision);
        $this->assertGroupEnabled($record, $setting);

        if ($record->document
            ->setting($setting->key())
            ->filter(fn (EncodedEntry $stored) => $stored->value->equals($encodedSetting))
            ->isDefined()) {
            return $this->unchanged($record);
        }

        $document = $record->document->withSetting(new EncodedEntry($setting->key(), $encodedSetting));

        return $this->revise(
            $record,
            $document,
            SettingTarget::Setting,
            $setting->key(),
        );
    }

    /**
     * Removes the setting's override without reading it, keeping every other entry; no override changes nothing.
     *
     * @throws CommandTransactionMissing
     * @throws SettingsConflict
     * @throws SettingDisabled
     * @throws SettingStorageInvalid
     */
    public function reset(Setting $setting, int $expectedRevision): SettingsChange
    {
        $owner = $this->registry->ownerOf($setting)->owner;
        $record = $this->lockedRecord($owner, $setting->key(), $expectedRevision);
        $this->assertGroupEnabled($record, $setting);

        if ($record->document->setting($setting->key())->isEmpty()) {
            return $this->unchanged($record);
        }

        $document = $record->document->withoutSetting($setting->key());

        return $this->revise(
            $record,
            $document,
            SettingTarget::Setting,
            $setting->key(),
        );
    }

    /**
     * Switches the group on or off without touching its settings; the same stored switch changes nothing. A stored
     * switch that is not a boolean is replaced without being read.
     *
     * @throws CommandTransactionMissing
     * @throws SettingsConflict
     */
    public function setToggle(ToggleGroup $group, bool $isEnabled, int $expectedRevision): SettingsChange
    {
        $owner = $this->registry->ownerOf($group)->owner;
        $record = $this->lockedRecord($owner, $group->key, $expectedRevision);
        $encodedToggle = EncodedValue::of($isEnabled);

        if ($record->document
            ->toggle($group->key)
            ->filter(fn (EncodedEntry $stored) => $stored->value->equals($encodedToggle))
            ->isDefined()) {
            return $this->unchanged($record);
        }

        $document = $record->document->withToggle(new EncodedEntry($group->key, $encodedToggle));

        return $this->revise(
            $record,
            $document,
            SettingTarget::Group,
            $group->key,
        );
    }

    /**
     * Removes the group's stored switch without reading it, so the group follows its declared default; its settings
     * keep their values. No stored switch changes nothing.
     *
     * @throws CommandTransactionMissing
     * @throws SettingsConflict
     */
    public function resetToggle(ToggleGroup $group, int $expectedRevision): SettingsChange
    {
        $owner = $this->registry->ownerOf($group)->owner;
        $record = $this->lockedRecord($owner, $group->key, $expectedRevision);

        if ($record->document->toggle($group->key)->isEmpty()) {
            return $this->unchanged($record);
        }

        return $this->revise($record, $record->document->withoutToggle($group->key), SettingTarget::Group, $group->key);
    }

    /**
     * The owner's record, made at revision 0 when absent and locked, at the revision the change was made against.
     *
     * @throws CommandTransactionMissing
     * @throws SettingsConflict
     */
    private function lockedRecord(string $owner, string $key, int $expectedRevision): SettingsRecord
    {
        $this->transaction->assertRunning(new SettingsRecord()->getConnection());
        SettingsRecord::create($owner);
        $record = $this->record->forOwner($owner)->locked()->resolve();

        if ($this->hasChangedRevision($record, $expectedRevision)) {
            throw SettingsConflict::for($owner, $key, $expectedRevision, $record->revision);
        }

        return $record;
    }

    /**
     * Refuses a change to a setting whose group is switched off, or whose group switch is stored wrongly.
     *
     * @throws SettingDisabled
     * @throws SettingStorageInvalid
     */
    private function assertGroupEnabled(SettingsRecord $record, Setting $setting): void
    {
        $group = $this->registry->groupOf($setting);

        if (! $this->isToggleGroup($group)) {
            return;
        }

        $stored = new StoredSettingSet(
            $record->owner,
            $record->revision,
            $record->document,
            $this->codec,
            $this->registry,
        );

        if ($this->isDisabledGroup($stored, $group)) {
            throw SettingDisabled::for($record->owner, $setting->key(), $group->key);
        }
    }

    private function unchanged(SettingsRecord $record): SettingsChange
    {
        $recordResource = $record->asResource();

        return new SettingsChange($recordResource->owner, $recordResource->revision, SettingsOutcome::Unchanged);
    }

    /**
     * Stores the document as the next revision and announces it once the command's transaction commits.
     */
    private function revise(
        SettingsRecord $record,
        SettingsDocument $document,
        SettingTarget $target,
        string $key,
    ): SettingsChange {
        $record->revise($document);
        $recordResource = $record->asResource();
        $this->resolver->forget($recordResource->owner);
        $changed = new SettingsChanged($recordResource->owner, $target, $key, $recordResource->revision);
        $this->replies->afterCommit($changed);

        return new SettingsChange($recordResource->owner, $recordResource->revision, SettingsOutcome::Changed);
    }

    /** @phpstan-assert-if-true ToggleGroup $group */
    private function isToggleGroup(GroupDeclaration $group): bool
    {
        return $group instanceof ToggleGroup;
    }

    private function hasChangedRevision(\App\Records\Models\SettingsRecord $record, int $expectedRevision): bool
    {
        return $record->revision !== $expectedRevision;
    }

    private function isDisabledGroup(
        \App\Settings\StoredSettingSet $stored,
        \App\Settings\Declarations\ToggleGroup $group,
    ): bool
    {
        return $stored->group($group) instanceof DisabledSettingsGroup;
    }
}
