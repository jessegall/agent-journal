<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Http\Resolvers\Settings\SettingsOfOwnersResolver;
use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Settings\Exceptions\SettingsUnavailable;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Support\Storage\SettingsDocument;
use Illuminate\Database\LostConnectionException;
use Illuminate\Database\QueryException;
use App\Deprecated\Settings\JournalSettings;
use App\Deprecated\Settings\StoredSettingSet;

/**
 * Fills a JournalSettings with every registered owner's settings in one read; only the container's binding and the
 * listener that rebinds it after a change run it, never a handler.
 *
 * @deprecated
 */
final readonly class JournalSettingsReader
{
    public function __construct(private SettingRegistry $registry, private SettingCodec $codec) {}

    /**
     * @throws SettingsUnavailable when the settings cannot be read
     */
    public function read(): JournalSettings
    {
        return new JournalSettings($this->setsOfOwners());
    }

    /**
     * Every registered owner's stored settings, by owner.
     *
     * @return array<string, StoredSettingSet>
     *
     * @throws SettingsUnavailable when the settings cannot be read
     */
    public function setsOfOwners(): array
    {
        $owners = array_keys($this->registry->definitions());
        $records = $this->recordsOf($owners);
        $sets = [];

        foreach ($owners as $owner) {
            $record = $records[$owner] ?? null;
            $revision = $record === null ? 0 : $record->revision;
            $document = $record === null ? SettingsDocument::empty() : $record->document;
            $sets[$owner] = new StoredSettingSet($owner, $revision, $document, $this->codec, $this->registry);
        }

        return $sets;
    }

    /**
     * The stored record of each owner that has one, none while the settings table does not exist yet.
     *
     * @param  list<string>  $owners
     * @return array<string, SettingsRecord>
     *
     * @throws SettingsUnavailable
     */
    private function recordsOf(array $owners): array
    {
        if (! new SettingsRecord()->hasStorage()) {
            return [];
        }

        try {
            $records = SettingsOfOwnersResolver::of($owners)->resolve();

            return $records->keyBy('owner')->all();
        } catch (QueryException|LostConnectionException $failure) {
            throw SettingsUnavailable::for(implode(', ', $owners), $failure);
        }
    }
}
