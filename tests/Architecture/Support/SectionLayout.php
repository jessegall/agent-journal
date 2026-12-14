<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The code with its section dividers laid out: a blank line above and below each, none in a class that has only one, and no blank
 * line above the first member of a class that opens without a divider.
 */
final class SectionLayout
{
    /**
     * The section a class keeps also when it is the only one: what proves it stands apart from what it does.
     */
    private const string KEPT_ALONE = 'Tests';

    /**
     * What is laid out wrong, by line.
     *
     * @var array<int, string>
     */
    public private(set) array $faults = [];

    /**
     * The lines as they are to be.
     *
     * @var list<string>
     */
    private array $lines = [];

    /**
     * The lines without text since the last line that has some, by their number.
     *
     * @var array<int, string>
     */
    private array $blankLines = [];

    /**
     * How many blank lines stand at most above the next line.
     */
    private int $blankLineLimit = PHP_INT_MAX;

    private function __construct() {}

    /**
     * Lays out the code of a file.
     *
     * @param  string  $code
     * @param  list<Node>  $statements
     * @return self
     */
    public static function of(string $code, array $statements): self
    {
        $layout = new self();
        $lines = explode("\n", $code);
        $dividers = [];
        $openings = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            $isDivider = static fn (int $line): bool => SectionDividerSyntax::hasForm(trim($lines[$line - 1]));
            $found = array_values(array_filter(SectionDividerSyntax::commentLinesOf($class), $isDivider));
            $isAlone = count($found) === 1 && SectionDividerSyntax::nameOf($lines[$found[0] - 1]) !== self::KEPT_ALONE;

            foreach ($found as $line) {
                $dividers[$line] = $isAlone;
            }

            foreach (array_slice($class->stmts, 0, 1) as $member) {
                $openings[self::openingAbove($lines, $member)] = true;
            }
        }

        foreach ($lines as $index => $text) {
            $layout->add($index + 1, $text, $dividers[$index + 1] ?? null, isset($openings[$index + 1]));
        }

        array_push($layout->lines, ...array_values($layout->blankLines));

        return $layout;
    }

    /**
     * The code as it is to be.
     */
    public function code(): string
    {
        return implode("\n", $this->lines);
    }

    /**
     * Takes in the next line; a divider is alone in its class, one of several, or no divider for none.
     */
    private function add(int $line, string $text, bool|null $isAlone, bool $isOpening): void
    {
        if (trim($text) === '') {
            $this->blankLines[$line] = $text;

            return;
        }

        if ($isAlone === true) {
            $this->faults[$line] = 'the only divider of its class divides nothing';

            $this->blankLineLimit = min($this->blankLineLimit, 1);

            return;
        }

        $this->addBlankLines($line, $isAlone === false);

        $this->lines[] = $text;

        $this->blankLineLimit = $isOpening ? 0 : PHP_INT_MAX;
    }

    /**
     * Puts the blank lines above the line: one above and below a divider, and else those that are there, up to the limit.
     */
    private function addBlankLines(int $line, bool $isDivider): void
    {
        $count = count($this->blankLines);
        $isBelowDivider = SectionDividerSyntax::hasForm(trim((string) array_last($this->lines)));
        $wanted = $isDivider || $isBelowDivider ? 1 : min($count, $this->blankLineLimit);

        if ($count < $wanted) {
            $this->faults[$line] = 'a blank line is missing at a divider';
        }

        if ($count > $wanted) {
            $this->faults[(int) array_key_first($this->blankLines)] = 'a blank line too many at a section or at the start of a class';
        }

        array_push($this->lines, ...array_pad(array_slice($this->blankLines, 0, $wanted), $wanted, ''));

        $this->blankLines = [];
    }

    /**
     * The line the class opens on, which is the last one with text above its first member.
     *
     * @param  list<string>  $lines
     * @param  Stmt  $member
     * @return int
     */
    private static function openingAbove(array $lines, Stmt $member): int
    {
        $first = $member->getComments()[0] ?? $member;
        $line = $first->getStartLine() - 1;

        while ($line > 1 && trim($lines[$line - 1]) === '') {
            $line--;
        }

        return $line;
    }
}
