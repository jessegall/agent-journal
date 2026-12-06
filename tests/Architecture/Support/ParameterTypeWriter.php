<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassMethod;

/**
 * Writes the doc types of a method's parameters into its doc comment.
 */
final class ParameterTypeWriter
{
    /**
     * The code with the method's doc comment giving each parameter its type: its line replaced, added to the comment,
     * or a comment written above a method that has none.
     *
     * @param  array<string, string>  $types  the doc type of each parameter, by its name
     */
    public static function write(string $code, ClassMethod $method, array $types): string
    {
        if ($types === []) {
            return $code;
        }

        $comment = $method->getDocComment();

        if ($comment === null) {
            $start = (int) strrpos(substr($code, 0, $method->getStartFilePos()), "\n") + 1;
            $lines = implode('', array_map(self::lineOf(...), array_keys($types), $types));

            return substr($code, 0, $start)."    /**\n{$lines}     */\n".substr($code, $start);
        }

        $text = $comment->getText();

        foreach ($types as $name => $type) {
            $text = self::withLine($text, $name, $type);
        }

        return substr($code, 0, $comment->getStartFilePos()).$text.substr($code, $comment->getEndFilePos() + 1);
    }

    private static function withLine(string $comment, string $name, string $type): string
    {
        $line = self::lineOf($name, $type);
        $pattern = '/^ *\* @param\s+.+?\s+\$'.preg_quote($name, '/').'(?:[ \t][^\n]*)?\n/m';
        $replaced = preg_replace($pattern, $line, $comment, 1, $count);

        if ($count === 1) {
            return (string) $replaced;
        }

        $end = (int) strrpos($comment, '     */');

        return substr($comment, 0, $end).$line.'     */';
    }

    private static function lineOf(string $name, string $type): string
    {
        return "     * @param  {$type}  \${$name}\n";
    }
}
