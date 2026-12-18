<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpParser\Node;

/**
 * One change a refactoring tool makes to a file's code: the text that replaces the bytes from start up to end, or none
 * for a change that only takes them out.
 */
final readonly class SourceEdit
{
    /**
     * @param  int  $start
     * @param  int  $end
     * @param  Option<string>  $text
     */
    private function __construct(
        public int $start,
        public int $end,
        public Option $text = new None(),
    ) {}

    /**
     * Writes the text in place of the node's own code.
     */
    public static function replacing(Node $node, string $text): self
    {
        return new self($node->getStartFilePos(), $node->getEndFilePos() + 1, new Some($text));
    }

    /**
     * @param  int  $start
     * @param  int  $end
     * @param  string  $text
     * @return self
     */
    public static function between(int $start, int $end, string $text): self
    {
        return new self($start, $end, new Some($text));
    }

    /**
     * Takes out the bytes from start up to end.
     */
    public static function removing(int $start, int $end): self
    {
        return new self($start, $end);
    }

    /**
     * @param  int  $position
     * @param  string  $text
     * @return self
     */
    public static function inserting(int $position, string $text): self
    {
        return new self($position, $position, new Some($text));
    }

    /**
     * Takes out the whole lines the node stands on, its doc comment included.
     */
    public static function removingLinesOf(string $code, Node $node): self
    {
        $comments = $node->getComments();
        $firstPosition = $comments === [] ? $node->getStartFilePos() : $comments[0]->getStartFilePos();
        $lineBefore = strrpos(substr($code, 0, $firstPosition), "\n");
        $lineEnd = strpos($code, "\n", $node->getEndFilePos());
        $start = $lineBefore === false ? 0 : $lineBefore + 1;
        $end = $lineEnd === false ? strlen($code) : $lineEnd + 1;

        return new self($start, $end);
    }

    /**
     * Takes out a class member's lines and the blank line that parts it from the next member.
     */
    public static function removingMember(string $code, Node $member): self
    {
        $lines = self::removingLinesOf($code, $member);
        $hasBlankLineAfter = substr($code, $lines->end, 1) === "\n";

        $end = $hasBlankLineAfter ? $lines->end + 1 : $lines->end;

        return new self($lines->start, $end);
    }

    /**
     * The code with the change made, for code that starts at the offset in the file.
     */
    public function appliedTo(string $code, int $offset = 0): string
    {
        $pieces = [
            substr($code, 0, $this->start - $offset),
            ...$this->text,
            substr($code, $this->end - $offset),
        ];

        return implode($pieces);
    }

    /**
     * @param  self  $other
     * @return bool
     */
    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }
}
