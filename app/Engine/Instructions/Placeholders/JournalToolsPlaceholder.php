<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Placeholders;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Override;

/**
 * The journal's tools an agent may use, one name to a line; a domain gives a shorter list with a placeholder of this key.
 */
final readonly class JournalToolsPlaceholder implements InstructionPlaceholder
{
    /**
     * The key.
     */
    public const string KEY = 'journal.tools';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function description(): string
    {
        return __('core.instructions.placeholders.journal_tools');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        $names = array_map(static fn (string $name): string => "- {$name}", JournalServer::toolNames());

        return new Some(implode("\n", $names));
    }
}
