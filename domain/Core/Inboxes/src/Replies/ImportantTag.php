<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use App\Engine\Parsing\MatchRemover;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;
use Override;

/**
 * Reads the line with which the writer of a text calls it important, ![[Important]]. In a block of code it is only an
 * example.
 */
#[Scoped]
final readonly class ImportantTag implements Contracts\ImportantTag
{
    /**
     * The line as a writer gives it.
     */
    public const string LINE = '![[Important]]';

    /**
     * The tag at the start of a line, with what separates it from the words after it.
     */
    private const string PATTERN = '/\A[ \t]*!\[\[important\]\][ \t]*(?:\r?\n)?/i';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isIn(string $text): bool
    {
        $without = $this->without($text);

        return $without !== $text && Option::fromValue(trim($without))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAlone(string $text): bool
    {
        $without = $this->without($text);

        return $without !== $text && Option::fromValue(trim($without))->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function without(string $text): string
    {
        return implode($this->linesWithout($text));
    }

    /**
     * The text before the tag it ends with; none when it ends with other words.
     *
     * @param  string  $text
     * @return Option<string>
     */
    public function beforeClosing(string $text): Option
    {
        $lines = preg_split('/(?<=\n)/', rtrim($text)) ?: [];
        $last = (string) array_pop($lines);
        $fence = new CodeFence();
        $isInCode = false;

        foreach ([...$lines, $last] as $line) {
            $isInCode = $fence->takes($line);
        }

        if ($isInCode || ! $this->isAlone($last)) {
            return new None();
        }

        return new Some(implode($lines));
    }

    /**
     * The lines of the text, those that open with the tag without it.
     *
     * @param  string  $text
     * @return list<string>
     */
    private function linesWithout(string $text): array
    {
        $fence = new CodeFence();
        $lines = [];

        $written = preg_split('/(?<=\n)/', $text) ?: [$text];

        foreach ($written as $line) {
            $lines[] = $this->untaggedLine($fence, $line);
        }

        return $lines;
    }

    /**
     * The line without the tag, outside a code block.
     */
    private function untaggedLine(CodeFence $fence, string $line): string
    {
        if ($fence->takes($line)) {
            return $line;
        }

        return MatchRemover::remove(self::PATTERN, $line);
    }
}
