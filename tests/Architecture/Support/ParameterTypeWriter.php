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
     * The code with the method's doc comment giving each parameter its type, in the order given: its lines written
     * anew in the comment, or a comment written above a method that has none.
     *
     * @param  string  $code
     * @param  ClassMethod  $method
     * @param  array<string, string>  $types  the doc type of each parameter, by its name
     * @return string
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

        $text = self::withLines($comment->getText(), $types);

        return substr($code, 0, $comment->getStartFilePos()).$text.substr($code, $comment->getEndFilePos() + 1);
    }

    /**
     * The comment with the parameters' lines in the order given, above the lines of its other parameters.
     *
     * @param  string  $comment
     * @param  array<string, string>  $types
     * @return string
     */
    private static function withLines(string $comment, array $types): string
    {
        if (! str_contains($comment, "\n")) {
            $content = trim(substr($comment, 3, -2));
            $comment = "/**\n     * {$content}\n     */";
        }

        foreach (array_keys($types) as $name) {
            $pattern = '/^ *\* @param\s+.+?\s+\$'.preg_quote($name, '/').'(?:[ \t][^\n]*)?\n/m';
            $comment = (string) preg_replace($pattern, '', $comment, 1);
        }

        $lines = implode('', array_map(self::lineOf(...), array_keys($types), $types));
        $found = preg_match('/^ *\* @param\s/m', $comment, $match, PREG_OFFSET_CAPTURE);
        $offset = $found === 1 ? $match[0][1] : (int) strrpos($comment, '     */');

        return substr($comment, 0, $offset).$lines.substr($comment, $offset);
    }

    /**
     * @param  string  $name
     * @param  string  $type
     * @return string
     */
    private static function lineOf(string $name, string $type): string
    {
        return "     * @param  {$type}  \${$name}\n";
    }
}
