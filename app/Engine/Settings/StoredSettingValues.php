<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Options\Option;
use App\Engine\Settings\Models\SettingValue;

/**
 * The values the user changed, read in one query per request instead of one per setting; a change of a setting forgets
 * them, so the next read sees it.
 */
final class StoredSettingValues
{
    /**
     * The changed values by their key, once read.
     *
     * @var array<string, SettingValue>
     */
    private array $byKey;

    /**
     * The value the user gave the setting; none when it keeps its default.
     *
     * @param  string  $key
     * @return Option<SettingValue>
     */
    public function find(string $key): Option
    {
        $this->byKey ??= SettingValue::query()->get()->keyBy('key')->all();

        return Option::fromArraysValue($this->byKey, $key);
    }

    /**
     * Forgets the values read, after a setting changed.
     */
    public function forget(): void
    {
        unset($this->byKey);
    }
}
