<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Scripts\Language\ScriptRegistry;

/**
 * Every word and full name the journal holds for scripts now, which a compiled script's uses are checked against.
 */
final class ScriptVocabulary extends JournalDto
{
    /**
     * @param  list<string>  $names
     */
    public function __construct(public readonly array $names) {}

    /**
     * The words the registry holds now.
     */
    public static function of(ScriptRegistry $registry): self
    {
        return new self($registry->names());
    }

    /**
     * Whether the journal holds every one of the uses now.
     *
     * @param  list<string>  $uses
     * @return bool
     */
    public function isComplete(array $uses): bool
    {
        return $this->missingOf($uses) === [];
    }

    /**
     * The uses the journal does not hold now, each once.
     *
     * @param  list<string>  $uses
     * @return list<string>
     */
    public function missingOf(array $uses): array
    {
        $missing = array_diff($uses, $this->names);
        $unique = array_unique($missing);

        return array_values($unique);
    }

    /**
     * A fingerprint of the names, the same for the same names in any order.
     */
    public function digest(): string
    {
        $names = $this->names;

        sort($names);

        return hash('xxh128', implode("\n", $names));
    }
}
