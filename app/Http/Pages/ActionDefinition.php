<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Pages\Contracts\ActionMark;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Pages\Exceptions\ActionMarkConflict;
use App\Mcp\JournalTool;
use Override;

/**
 * One kind of action a domain declares: its key, its moment, its line, and the tools it covers; the default covers
 * every tool of the domain no other action names. An action whose line a class of the domain writes names that class
 * as its producer, and the dialog that opens what the line stands behind, with the version of what that dialog reads.
 */
final readonly class ActionDefinition implements ActionMark
{
    /**
     * @param  string  $name
     * @param  MarkStep  $when
     * @param  MarkPreview  $line
     * @param  list<class-string<JournalTool>>  $tools
     * @param  bool  $isDefault
     * @param  class-string|null  $writer  the class that writes the line; none for a line written at the request itself
     * @param  class-string|null  $dialog  the class that reads what the line opens; none for a line of public facts only
     * @param  int  $version  the version of the content the line keeps for its dialog
     */
    public function __construct(
        public string $name,
        public MarkStep $when,
        public MarkPreview $line,
        public array $tools = [],
        public bool $isDefault = false,
        public string|null $writer = null,
        public string|null $dialog = null,
        public int $version = 1,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function step(): MarkStep
    {
        return $this->when;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preview(): MarkPreview
    {
        return $this->line;
    }

    /**
     * The claims of tools so far with this action's own tools added; a tool another action claims is refused.
     *
     * @param  array<string, self>  $named
     * @return array<string, self>
     */
    public function claimedIn(array $named): array
    {
        foreach ($this->tools as $tool) {
            $previous = $named[$tool] ?? null;

            if ($previous !== null) {
                throw ActionMarkConflict::twoActions($tool, $previous->key(), $this->name);
            }

            $named[$tool] = $this;
        }

        return $named;
    }
}
