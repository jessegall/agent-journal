<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalDto;

/**
 * One table of a TOML text: its name and what each of its keys is set to.
 */
final class TomlTable extends JournalDto
{
    /**
     * @param  string  $name
     * @param  array<string, string>  $entries
     */
    public function __construct(
        public readonly string $name,
        #[KeyedByName('each key of the table')]
        public array $entries = [],
    ) {}
}
