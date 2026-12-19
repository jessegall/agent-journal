<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Mcp\JournalTool;

/**
 * One kind of action a domain declares: its key, its moment, its line, and the tools it covers; the default covers
 * every tool of the domain no other action names. An action whose line a class of the domain writes names that class
 * as its producer, and the dialog that opens what the line stands behind, with the version of what that dialog reads.
 */
final readonly class ActionDefinition
{
    /**
     * @param  string  $name
     * @param  MarkStep  $when
     * @param  MarkPreview  $line
     * @param  list<class-string<JournalTool>>  $tools
     * @param  bool  $isDefault
     * @param  int  $version  the version of the content the line keeps for its dialog
     * @param  Option<class-string>  $writer  the class that writes the line; none for a line written at the request itself
     * @param  Option<class-string>  $dialog  the class that reads what the line opens; none for a line of public facts only
     */
    public function __construct(
        public string $name,
        public MarkStep $when,
        public MarkPreview $line,
        public array $tools = [],
        public bool $isDefault = false,
        public int $version = 1,
        public Option $writer = new None(),
        public Option $dialog = new None(),
    ) {}

    /**
     * Each of the definition's own tools, claimed by it.
     *
     * @return array<class-string, self>
     */
    public function claims(): array
    {
        return array_fill_keys($this->tools, $this);
    }
}
