<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Enums\Join;
use Override;

/**
 * One simple command: the segment it is, and the command lists its substitutions run.
 */
final class SimpleCommandNode extends JournalDto implements Node
{
    /**
     * @param  CommandSegment  $segment  the segment, its join taken from where the command stands
     * @param  list<CommandListNode>  $substitutions
     */
    public function __construct(
        public readonly CommandSegment $segment,
        public readonly array $substitutions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function segments(Join $after): array
    {
        $segments = [
            $this->segment->withJoin($after),
        ];

        foreach ($this->substitutions as $substitution) {
            array_push($segments, ...$substitution->segments(Join::End));
        }

        return $segments;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function compoundRedirects(): array
    {
        $redirects = [];

        foreach ($this->substitutions as $substitution) {
            array_push($redirects, ...$substitution->compoundRedirects());
        }

        return $redirects;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSupported(): bool
    {
        return array_all($this->substitutions, self::isSupportedList(...));
    }

    /**
     * Whether the command list could be read.
     */
    private static function isSupportedList(CommandListNode $list): bool
    {
        return $list->isSupported();
    }
}
