<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Pages\Contracts\ActionMark;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkMoment;
use App\Http\Pages\Exceptions\ActionMarkConflict;
use App\Mcp\JournalTool;
use Override;

/**
 * One kind of action a domain declares: its key, its moment, its line, and the tools it covers; the default covers
 * every tool of the domain no other action names.
 */
final readonly class ActionDefinition implements ActionMark
{
    /**
     * @param  string  $name
     * @param  MarkMoment  $when
     * @param  MarkPreview  $line
     * @param  list<class-string<JournalTool>>  $tools
     * @param  bool  $isDefault
     */
    public function __construct(
        public string $name,
        public MarkMoment $when,
        public MarkPreview $line,
        public array $tools = [],
        public bool $isDefault = false,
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
    public function moment(): MarkMoment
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
            $prior = $named[$tool] ?? null;

            if ($prior !== null) {
                throw ActionMarkConflict::twoActions($tool, $prior->key(), $this->name);
            }

            $named[$tool] = $this;
        }

        return $named;
    }
}
