<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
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
     * The pin as one word, such as search-tools@2.
     */
    public function pin(): string
    {
        return "{$this->key}@{$this->version}";
    }
}
