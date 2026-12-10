<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Support\Casts;

use App\Deprecated\Settings\Exceptions\SettingsDocumentInvalid;
use App\Deprecated\Settings\SettingKey;
use App\Deprecated\Settings\Storage\EncodedEntry;
use App\Deprecated\Settings\Storage\EncodedValue;
use App\Deprecated\Shell\Attributes\DecodesAnyJson;
use App\Deprecated\Support\Storage\SettingsDocument;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use JsonException;
use stdClass;

/**
 * Reads the JSON document column as a SettingsDocument, checking only its structure: the wrapper, the shape and key
 * of each entry, unique keys within a list and the size. Whether a value suits its setting is left to the reader.
 *
 * @implements CastsAttributes<SettingsDocument, SettingsDocument>
 *
 * @deprecated
 */
final class SettingsDocumentCast implements CastsAttributes
{
    /**
     * Its entry values are any JSON type, kept as stored, so the wrapper is checked key by key, not by a Data class.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws SettingsDocumentInvalid
     */
    #[DecodesAnyJson]
    public function get(Model $model, string $key, mixed $value, array $attributes): SettingsDocument
    {
        $owner = (string) $attributes['owner'];

        if (! $this->isValueText($value)) {
            throw SettingsDocumentInvalid::wrongWrapper($owner);
        }

        $this->assertSizeWithinLimit($owner, $value);

        try {
            $wrapper = json_decode($value, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $cause) {
            throw SettingsDocumentInvalid::notJson($owner, previous: $cause);
        }

        return $this->documentFromWrapper($owner, $wrapper);
    }

    /**
     * @param  SettingsDocument  $value
     * @param  array<string, mixed>  $attributes
     * @return array<string, string>
     *
     * @throws SettingsDocumentInvalid
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $json = $value->toJson();
        $this->assertSizeWithinLimit((string) $attributes['owner'], $json);

        return [$key => $json];
    }

    /**
     * @throws SettingsDocumentInvalid
     */
    private function assertSizeWithinLimit(string $owner, string $json): void
    {
        if ($this->exceedsDocumentSizeLimit($json)) {
            throw SettingsDocumentInvalid::tooLarge($owner, strlen($json), SettingsDocument::MOST_BYTES);
        }
    }

    /**
     * Whether the object has these properties and no other, in any order.
     *
     * @param  list<string>  $names  sorted
     */
    private function holdsExactly(stdClass $object, array $names): bool
    {
        $properties = array_map(strval(...), array_keys(get_object_vars($object)));
        sort($properties);

        return $properties === $names;
    }

    /**
     * The entries of one list by key, each as its key and its encoded value.
     *
     * @param  list<mixed>  $records
     * @return array<string, array{key: string, value: EncodedValue}>
     *
     * @throws SettingsDocumentInvalid
     */
    private function entries(string $owner, string $listName, array $records): array
    {
        $settingsByKey = [];

        foreach ($records as $position => $entry) {
            if ($this->hasInvalidSettingEntry($entry)) {
                throw SettingsDocumentInvalid::malformedEntry($owner, $listName, $position);
            }

            if ($this->hasDuplicateSetting($entry, $settingsByKey)) {
                throw SettingsDocumentInvalid::duplicateKey($owner, $listName, $position);
            }

            $settingsByKey[$entry->key] = [
                'key' => $entry->key,
                'value' => EncodedValue::of($entry->value),
            ];
        }

        return $settingsByKey;
    }

    /**
     * Whether a decoded value is the document's wrapper: an object holding exactly a settings list and a toggles list.
     *
     * @phpstan-assert-if-true stdClass&object{settings: list<mixed>, toggles: list<mixed>} $wrapper
     */
    private function isWrapper(mixed $wrapper): bool
    {
        return $wrapper instanceof stdClass
            && $this->holdsExactly($wrapper, ['settings', 'toggles'])
            && is_array($wrapper->settings) && array_is_list($wrapper->settings)
            && is_array($wrapper->toggles) && array_is_list($wrapper->toggles);
    }

    /**
     * @param  list<mixed>  $records
     * @return array<string, EncodedEntry>
     */
    private function encodedEntries(string $owner, string $listName, array $records): array
    {
        $entries = $this->entries($owner, $listName, $records);

        return array_map(fn (array $entry) => new EncodedEntry($entry['key'], $entry['value']), $entries);
    }

    private function documentFromWrapper(string $owner, mixed $wrapper): SettingsDocument
    {
        if (! $this->isWrapper($wrapper)) {
            throw SettingsDocumentInvalid::wrongWrapper($owner);
        }

        $settings = $this->encodedEntries($owner, 'settings', $wrapper->settings);
        $toggles = $this->encodedEntries($owner, 'toggles', $wrapper->toggles);

        return new SettingsDocument(
            $settings,
            $toggles,
        );
    }

    /** @phpstan-assert-if-true string $value */
    private function isValueText(mixed $value): bool
    {
        return is_string($value);
    }

    private function exceedsDocumentSizeLimit(string $json): bool
    {
        return strlen($json) > SettingsDocument::MOST_BYTES;
    }

    /** @phpstan-assert-if-false =\stdClass $entry */
    private function hasInvalidSettingEntry(mixed $entry): bool
    {
        return ! $entry instanceof stdClass
            || ! $this->holdsExactly($entry, ['key', 'value'])
            || ! is_string($entry->key)
            || ! SettingKey::isValidKey($entry->key);
    }

    /** @param  array<array-key, mixed>  $byKey */
    private function hasDuplicateSetting(stdClass $entry, array $byKey): bool
    {
        return array_key_exists($entry->key, $byKey);
    }
}
