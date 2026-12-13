<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\StorageEntryType;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry only a storage holds: a file with its size in bytes, a branch with its number of commits, a stash or a commit.
 */
#[TypeScript]
final class StorageEntryData extends JournalData
{
    public function __construct(
        public readonly StorageEntryType $type,
        public readonly string $name,
        public readonly int $amount,
    ) {}

    /**
     * The entry of one line the checkout script printed: its type, its amount and its name.
     */
    public static function fromString(string $line): self
    {
        $type = StorageEntryType::from(Str::before($line, ' '));
        $rest = Str::after($line, ' ');
        $amount = (int) Str::before($rest, ' ');

        return new self($type, Str::after($rest, ' '), $amount);
    }
}
