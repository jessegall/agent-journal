<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Instructions\Placeholders\JournalToolsPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Profiles\Support\AgentAccessReader;
use Override;

/**
 * The journal tools the agent's profile allows, one to a line; every tool for an agent whose profile names none.
 */
#[PlaceholderKey(JournalToolsPlaceholder::KEY)]
final readonly class ProfileToolsPlaceholder implements InstructionPlaceholder
{
    public function __construct(private ToolIndex $tools, private AgentAccessReader $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('core.instructions.placeholders.journal_tools');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueFor(Actor $actor): Option
    {
        $names = $this->access->accessOf($actor->actorId())->journalToolsAmong($this->tools->names());
        $lines = array_map(static fn (string $name): string => "- {$name}", $names);

        return new Some(implode("\n", $lines));
    }
}
