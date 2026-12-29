<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Mcp\ToolGroupCollector;

/**
 * Makes what a tool says of itself safe HTML in which the name of another tool is a link to its page.
 */
final readonly class ToolTextLinker
{
    /**
     * A word written as the name of a tool.
     */
    private const string NAME = '/\b[a-z]+(?:_[a-z]+)*\b/';

    public function __construct(private ToolGroupCollector $tools) {}

    /**
     * The text as safe HTML, with links to the tools it names.
     */
    public function htmlOf(string $text): string
    {
        return (string) preg_replace_callback(self::NAME, $this->linkOf(...), e($text));
    }

    /**
     * The word as a link when a tool has that name, or as it stands. A tool with a plain word for a name, such as search,
     * is no link, as the word is mostly just a word.
     *
     * @param  array<string>  $found
     * @return string
     */
    private function linkOf(array $found): string
    {
        $word = $found[0];

        if (! str_contains($word, '_') || $this->tools->groupWith($word)->isEmpty()) {
            return $word;
        }

        $address = e(route('help.tools.show', $word));

        return __('core.help.tool_text_linker.link_of', [
            'address' => $address,
            'word' => $word,
        ]);
    }
}
