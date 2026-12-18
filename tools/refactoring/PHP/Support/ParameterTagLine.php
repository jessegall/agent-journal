<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Illuminate\Support\Str;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * Writes the @param line of one parameter, or the @return line, into a method's doc comment: its line takes the new
 * type when it has one, else a new line goes where the tags' order puts it.
 */
final class ParameterTagLine
{
    /**
     * The spaces before the star of a doc comment's lines on a method of a class.
     */
    private const string INDENT = '     ';

    /**
     * The start of an @param line.
     */
    private const string PARAMETER_LINE = '/^\s*\*\s*@param\b/';

    /**
     * The start of an @return line.
     */
    private const string RETURN_LINE = '/^\s*\*\s*@return\b/';

    /**
     * The start of an @throws line.
     */
    private const string THROWS_LINE = '/^\s*\*\s*@throws\b/';

    /**
     * The start of a line of any tag but @template.
     */
    private const string TAG_LINE = '/^\s*\*\s*@(?!template)\w/';

    /**
     * The start of a line that goes on the tag above it.
     */
    private const string FOLLOWING_LINE = '/^\s*\*\s+[^@\s\/]/';

    /**
     * The method's doc comment with the parameter's @param line giving the type, written new when the method has none.
     */
    public static function typed(ClassMethod $method, string $name, string $type): string
    {
        $tag = self::tagOf($method, $name, $type);
        $pattern = self::parameterPatternOf($name);

        return self::withTag($method, $tag, $pattern, self::positionFor(?, $method, $name));
    }

    /**
     * The method's doc comment with the @return line giving the type, written new when the method has none.
     */
    public static function returnTyped(ClassMethod $method, string $type): string
    {
        return self::withTag($method, "@return {$type}", self::RETURN_LINE, self::returnPositionFor(...));
    }

    /**
     * Whether the method's doc comment has an @param line for the parameter.
     */
    public static function hasLine(ClassMethod $method, string $name): bool
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return false;
        }

        $lines = self::linesOf($comment->getText());

        return self::tagLineOf($lines, $name) !== null;
    }

    /**
     * The method's doc comment with the tag on the line the pattern finds, else on a new line where the position puts
     * it among the comment's lines.
     *
     * @param  ClassMethod  $method
     * @param  string  $tag
     * @param  string  $pattern
     * @param  callable(list<string>): int  $position
     * @return string
     */
    private static function withTag(ClassMethod $method, string $tag, string $pattern, callable $position): string
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return "/**\n".self::INDENT."* {$tag}\n".self::INDENT.'*/';
        }

        $lines = self::linesOf($comment->getText());
        $indent = self::indentOf($lines[count($lines) - 1]);
        $line = "{$indent}* {$tag}";
        $found = self::firstLineMatching($lines, $pattern);

        if ($found !== null) {
            $lines[$found] = $line;

            return implode("\n", $lines);
        }

        $added = self::hasTag($lines) ? [$line] : [
            "{$indent}*",
            $line,
        ];

        array_splice($lines, $position($lines), 0, $added);

        return implode("\n", $lines);
    }

    /**
     * Where a new @return line goes: after the last @param tag, or before the first @throws line, or before the
     * closing line.
     *
     * @param  list<string>  $lines
     * @return int
     */
    private static function returnPositionFor(array $lines): int
    {
        $parameterLines = array_keys(array_filter($lines, self::isParameterLine(...)));

        if ($parameterLines !== []) {
            return self::endOfTag($lines, max($parameterLines)) + 1;
        }

        return self::firstLineMatching($lines, self::THROWS_LINE) ?? count($lines) - 1;
    }

    /**
     * Whether the line starts an @param tag.
     */
    private static function isParameterLine(string $line): bool
    {
        return preg_match(self::PARAMETER_LINE, $line) === 1;
    }

    /**
     * The comment's lines, a comment on one line written out on three.
     *
     * @param  string  $comment
     * @return list<string>
     */
    private static function linesOf(string $comment): array
    {
        if (str_contains($comment, "\n")) {
            return explode("\n", $comment);
        }

        $text = trim(Str::between($comment, '/**', '*/'));

        return [
            '/**',
            self::INDENT."* {$text}",
            self::INDENT.'*/',
        ];
    }

    /**
     * Where a new line goes: after the line of the nearest parameter before it that has one, or before the first @param
     * line, or before the first tag that is no @template, or before the closing line.
     *
     * @param  list<string>  $lines
     * @param  ClassMethod  $method
     * @param  string  $name
     * @return int
     */
    private static function positionFor(array $lines, ClassMethod $method, string $name): int
    {
        $names = array_map(self::nameOf(...), $method->params);
        $position = (int) array_search($name, $names, true);

        foreach (array_reverse(array_slice($names, 0, $position)) as $previousName) {
            $previousLine = self::tagLineOf($lines, $previousName);

            if ($previousLine !== null) {
                return self::endOfTag($lines, $previousLine) + 1;
            }
        }

        return self::firstLineMatching($lines, self::PARAMETER_LINE) ?? self::firstLineMatching($lines, self::TAG_LINE) ?? count($lines) - 1;
    }

    /**
     * The index of the first line that matches the pattern, or null when none does.
     *
     * @param  list<string>  $lines
     * @param  string  $pattern
     * @return int|null
     */
    private static function firstLineMatching(array $lines, string $pattern): int|null
    {
        foreach ($lines as $index => $line) {
            if (preg_match($pattern, $line) === 1) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Whether a line of the comment starts a tag.
     *
     * @param  list<string>  $lines
     * @return bool
     */
    private static function hasTag(array $lines): bool
    {
        return array_any($lines, static fn (string $line): bool => preg_match('/^\s*\*\s*@\w/', $line) === 1);
    }

    /**
     * The index of the @param line of the parameter, or null when there is none.
     *
     * @param  list<string>  $lines
     * @param  string  $name
     * @return int|null
     */
    private static function tagLineOf(array $lines, string $name): int|null
    {
        return self::firstLineMatching($lines, self::parameterPatternOf($name));
    }

    /**
     * The pattern of the @param line of the parameter of the name.
     */
    private static function parameterPatternOf(string $name): string
    {
        $quotedName = preg_quote($name, '/');

        return "/^\\s*\\*\\s*@param\\s[^\\n]*\\\${$quotedName}\\b/";
    }

    /**
     * The index of the last line of the tag that starts at the index: the lines after it that start no tag of their own.
     *
     * @param  list<string>  $lines
     * @param  int  $start
     * @return int
     */
    private static function endOfTag(array $lines, int $start): int
    {
        $end = $start;

        while (isset($lines[$end + 1]) && preg_match(self::FOLLOWING_LINE, $lines[$end + 1]) === 1) {
            $end++;
        }

        return $end;
    }

    /**
     * The @param tag of the parameter with the type, its name spread when the parameter is variadic.
     */
    private static function tagOf(ClassMethod $method, string $name, string $type): string
    {
        if (self::isVariadic($method, $name)) {
            return "@param  {$type}  ...\${$name}";
        }

        return "@param  {$type}  \${$name}";
    }

    /**
     * Whether the method's parameter of the name takes any number of values.
     */
    private static function isVariadic(ClassMethod $method, string $name): bool
    {
        foreach ($method->params as $parameter) {
            if (self::nameOf($parameter) === $name) {
                return $parameter->variadic;
            }
        }

        return false;
    }

    /**
     * The parameter's name without its dollar sign.
     */
    private static function nameOf(Param $parameter): string
    {
        /** @var Variable $variable */
        $variable = $parameter->var;
        /** @var string $name a parameter is always named in the code itself */
        $name = $variable->name;

        return $name;
    }

    /**
     * The spaces before the closing line's star.
     */
    private static function indentOf(string $closingLine): string
    {
        return substr($closingLine, 0, strspn($closingLine, ' '));
    }
}
