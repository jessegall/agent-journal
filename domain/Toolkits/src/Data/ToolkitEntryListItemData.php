<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\ListPageItemData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit or a tool in the list: its name with the commands it gives under it, and in how many images or toolkits it
 * is.
 */
#[TypeScript]
final class ToolkitEntryListItemData extends ListPageItemData
{
    /**
     * Where the entry is now, such as 2 uses; left out until it is given.
     */
    public string|Optional $usage;

    /**
     * The commands the entry gives, each once.
     *
     * @var list<string>
     */
    public array $commands = [];

    /**
     * What the entry is in a few words, such as Custom · 3 commands; left out for a tool.
     */
    public string|Optional $summary;

    /**
     * The item with the words for where the entry is now.
     */
    public function withUsage(string $usage): self
    {
        return clone ($this, ['usage' => $usage]);
    }

    /**
     * The item with the commands it gives.
     *
     * @param  list<string>  $commands
     * @return self
     */
    public function withCommands(array $commands): self
    {
        return clone ($this, ['commands' => $commands]);
    }

    /**
     * The item with what it is in a few words.
     */
    public function withSummary(string $summary): self
    {
        return clone ($this, ['summary' => $summary]);
    }
}
