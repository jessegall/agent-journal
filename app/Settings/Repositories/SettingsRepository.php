<?php

declare(strict_types=1);

namespace App\Settings\Repositories;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\SettingsRecordResolver;
use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\Contracts\Setting;
use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Contracts\SettingsRepository as SettingsResolverContract;
use App\Settings\Contracts\SettingsSnapshot as SettingsSnapshotContract;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Declarations\ChoiceSetting;
use App\Settings\Declarations\DecimalSetting;
use App\Settings\Declarations\EnumSetting;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\DisabledSettingsGroup;
use App\Settings\Dtos\Decimal;
use App\Settings\Exceptions\SettingsUnavailable;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingRegistry;
use App\Settings\SettingsSnapshot;
use App\Settings\StoredSettingSet;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Storage\SettingsDocument;
use BackedEnum;
use Illuminate\Database\LostConnectionException;
use Illuminate\Database\QueryException;

/**
 * Reads settings from each owner's shared record, one record read per owner for the request or job it is scoped to;
 * a write in the same request asks it to forget that owner. It never asks who is acting.
 */
final class SettingsRepository implements SettingsResolverContract
{
    /**
     * @var array<string, StoredSettingSet> by owner
     */
    private array $owners = [];

    private bool|null $isStorageReady = null;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly SettingsRecordResolver $record,

        // ----------[ Dependencies ]----------

        private readonly SettingRegistry $registry,
        private readonly SettingCodec $codec,

    ) {}

    public function string(StringSetting $setting): string
    {
        return $this->plain($setting)->string($setting);
    }

    public function boolean(BooleanSetting $setting): bool
    {
        return $this->plain($setting)->boolean($setting);
    }

    public function integer(IntegerSetting $setting): int
    {
        return $this->plain($setting)->integer($setting);
    }

    public function decimal(DecimalSetting $setting): Decimal
    {
        return $this->plain($setting)->decimal($setting);
    }

    /**
     * @template TValue of string|int
     *
     * @param  ChoiceSetting<TValue>  $setting
     * @return TValue
     */
    public function choice(ChoiceSetting $setting): string|int
    {
        return $this->plain($setting)->choice($setting);
    }

    public function enum(EnumSetting $setting): BackedEnum
    {
        return $this->plain($setting)->enum($setting);
    }

    public function group(ToggleGroup $group): EnabledSettingsGroup|DisabledSettingsGroup
    {
        return $this->stored($this->registry->ownerOf($group)->owner)->group($group);
    }

    public function snapshot(SettingsDefinition $definition): SettingsSnapshotContract
    {
        return new SettingsSnapshot($this->stored($this->registry->ownerOfDefinition($definition)));
    }

    /**
     * Drops what was read of the owner, so the next read sees a write made since.
     */
    public function forget(string $owner): void
    {
        unset($this->owners[$owner]);
    }

    private function plain(Setting $setting): StoredSettingSet
    {
        $stored = $this->stored($this->registry->ownerOf($setting)->owner);
        $stored->requirePlain($setting);

        return $stored;
    }

    /**
     * @throws SettingsUnavailable
     */
    private function stored(string $owner): StoredSettingSet
    {
        return $this->owners[$owner] ??= $this->read($owner);
    }

    /**
     * @throws SettingsUnavailable
     */
    private function read(string $owner): StoredSettingSet
    {
        $this->isStorageReady ??= $this->record->isStorageReady()->resolve();

        if (! $this->isStorageReady()) {
            return new StoredSettingSet($owner, 0, SettingsDocument::empty(), $this->codec, $this->registry);
        }

        try {
            $record = $this->record->sharedRuntimeForOwner($owner)->optional()->resolve();
        } catch (QueryException|LostConnectionException $failure) {
            throw SettingsUnavailable::for($owner, $failure);
        }

        return $record
            ->map(
                fn (SettingsRecord $found) => new StoredSettingSet(
                    $owner,
                    $found->revision,
                    $found->document,
                    $this->codec,
                    $this->registry,
                ),
            )
            ->getOrCall(
                fn () => new StoredSettingSet($owner, 0, SettingsDocument::empty(), $this->codec, $this->registry),
            );
    }

    private function isStorageReady(): bool
    {
        return (bool) ($this->isStorageReady);
    }
}
