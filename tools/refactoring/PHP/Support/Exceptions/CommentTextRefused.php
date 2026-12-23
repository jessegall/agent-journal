<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;
use Tools\Refactoring\PHP\Support\CommentText;

/**
 * A text for a doc comment that has no single place to stand in, so nothing of the run is written.
 */
final class CommentTextRefused extends RuntimeException
{
    /**
     * @param  string  $line
     * @return self
     */
    public static function unreadable(string $line): self
    {
        return new self("Write each text as path|place|text: {$line}");
    }

    /**
     * @param  CommentText  $text
     * @return self
     */
    public static function noFile(CommentText $text): self
    {
        return new self("{$text->path} is not one file of the codebase.");
    }

    /**
     * @param  CommentText  $text
     * @param  int  $count
     * @return self
     */
    public static function notFoundOnce(CommentText $text, int $count): self
    {
        return new self("{$text->path} holds \"{$text->place}\" {$count} times, and it must be there once.");
    }

    /**
     * @param  CommentText  $text
     * @return self
     */
    public static function givenTwice(CommentText $text): self
    {
        return new self("{$text->path} gets two texts for the comment at \"{$text->place}\".");
    }

    /**
     * @param  list<string>  $refusals
     * @return self
     */
    public static function all(array $refusals): self
    {
        return new self(implode("\n", $refusals));
    }
}
