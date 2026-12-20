<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Instructions\Placeholders\JournalToolsPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Contracts\ToolIndex;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * The journal tools the agent's profile allows, one to a line; every tool for an agent whose profile names none.
 */
#[PlaceholderKey(JournalToolsPlaceholder::KEY)]
final readonly class ProfileToolsPlaceholder implements InstructionPlaceholder
{
    public function __construct(private ToolIndex $tools) {}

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
        $names = Profile::query()
            ->forAgent($actor->actorId())
            ->option()
            ->map(self::toolsOf(...))
            ->filter(self::namesAny(...))
            ->getOrCall($this->tools->names(...));

        $lines = array_map(static fn (string $name): string => "- {$name}", $names);

        return new Some(implode("\n", $lines));
    }

    /**
     * The journal tools the profile allows; none when it allows them all.
     *
     * @param  Profile  $profile
     * @return list<string>
     */
    private static function toolsOf(Profile $profile): array
    {
        return $profile->access->journalTools;
    }

    /**
     * Whether the list names a tool.
     *
     * @param  list<string>  $names
     * @return bool
     */
    private static function namesAny(array $names): bool
    {
        return $names !== [];
    }
}
