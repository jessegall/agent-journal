<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * One catalogue entry pinned at one of its versions.
 */
final class EntryReferenceData extends JournalData
{
    public function __construct(
        #[Regex('/^[a-z][a-z0-9-]{0,63}$/')]
        public readonly string $key,
        #[Min(1)]
        public readonly int $version,
    ) {}

    /**
     * The entry a pin such as search-tools@2 names.
     */
    public static function fromPin(string $pin): self
    {
        [$key, $version] = explode('@', $pin, 2);

        return new self($key, (int) $version);
    }

    /**
     * The entry a name stands for: the one its pin names, or the newest revision of the entry with that key.
     *
     * @param  string  $name
     * @param  Collection<array-key, ToolkitEntry>  $entries  by their keys
     * @return self
     *
     * @throws ToolkitRefused
     */
    public static function ofName(string $name, Collection $entries): self
    {
        if (str_contains($name, '@')) {
            return self::fromPin($name);
        }

        $entry = $entries->get($name) ?? throw ToolkitRefused::missing([], $name);

        return $entry->reference();
    }

    /**
     * Whether the other reference names the same entry, at whichever version.
     */
    public function namesSameEntryAs(self $other): bool
    {
        return $this->key === $other->key;
    }

    /**
     * The pin as one word, such as search-tools@2.
     */
    public function pin(): string
    {
        return "{$this->key}@{$this->version}";
    }
}
