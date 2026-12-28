<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Support\Str;

/**
 * What an agent reads about the journal's tools at its start, before it looks one up: the subjects they are about and how
 * they are named. Made from the tools there are, so it names no part that is switched off.
 */
final readonly class ServerInstructions
{
    /**
     * From how many tools a subject is named.
     */
    private const int TOOLS_OF_A_SUBJECT = 4;

    /**
     * The most subjects named, so the first line stays within the 250 characters Codex shows of it.
     */
    private const int MOST_SUBJECTS = 18;

    public function __construct(private ToolIndex $index) {}

    /**
     * The whole text; its first line stands on its own, as Codex shows no more.
     */
    public function text(): string
    {
        $subjects = implode(', ', $this->subjects());

        return __('core.mcp.journal_server.instructions', ['subjects' => $subjects]);
    }

    /**
     * What the most tools are about, by the first word of their names; a word for one of many, such as plugin, is the
     * start of a longer name and no subject.
     *
     * @return list<string>
     */
    private function subjects(): array
    {
        $counts = collect($this->index->names())
            ->map(Str::before(?, '_'))
            ->filter(static fn (string $word): bool => Str::plural($word) === $word)
            ->countBy()
            ->filter(static fn (int $count): bool => $count >= self::TOOLS_OF_A_SUBJECT)
            ->sortDesc();

        return $counts->keys()->take(self::MOST_SUBJECTS)->sort()->values()->all();
    }
}
