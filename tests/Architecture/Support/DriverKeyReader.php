<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The keys drivers are stored under, read from each driver's key() method, and the strings elsewhere that write one.
 */
final class DriverKeyReader
{
    /**
     * Each key a driver of the statements returns from its key() method, with the driver's class.
     *
     * @param  array<Node>  $statements
     * @return array<string, string>
     */
    public static function declaredIn(array $statements): array
    {
        $keys = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $key = self::keyOf($class);

            if ($key !== '') {
                $keys[$key] = $class->namespacedName?->toString() ?? '';
            }
        }

        return $keys;
    }

    /**
     * Every string of the statements outside a driver's own key() method.
     *
     * @param  array<Node>  $statements
     * @return list<String_>
     */
    public static function stringsIn(array $statements): array
    {
        $declarations = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $method = self::isDriver($class) ? $class->getMethod('key') : null;

            if ($method !== null) {
                $declarations[] = $method;
            }
        }

        $strings = NodeIndex::findInstanceOf($statements, String_::class);

        return array_values(array_filter($strings, static fn (String_ $string): bool => ! self::isInside($string, $declarations)));
    }

    /**
     * Whether the text is a driver's key or a piece one is built from, such as '.terminal' or 'claude.'.
     *
     * @param  string  $text
     * @param  list<string>  $keys
     * @return bool
     */
    public static function isKeyPiece(string $text, array $keys): bool
    {
        foreach ($keys as $key) {
            [$program, $mode] = explode('.', $key, 2) + [1 => ''];

            $pieces = [
                $key,
                ".{$mode}",
                "{$program}.",
            ];

            if (in_array($text, $pieces, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The key a driver class returns from its static key() method; empty for any other class.
     */
    private static function keyOf(Class_ $class): string
    {
        $method = self::isDriver($class) ? $class->getMethod('key') : null;
        $return = $method?->stmts[0] ?? null;
        $isLiteral = $return instanceof Return_ && $return->expr instanceof String_;

        if ($isLiteral) {
            return $return->expr->value;
        }

        return '';
    }

    /**
     * Whether the class implements an interface named Driver.
     */
    private static function isDriver(Class_ $class): bool
    {
        return array_any($class->implements, static fn (Name $name): bool => $name->getLast() === 'Driver');
    }

    /**
     * Whether the string lies inside one of the methods.
     *
     * @param  String_  $string
     * @param  list<ClassMethod>  $methods
     * @return bool
     */
    private static function isInside(String_ $string, array $methods): bool
    {
        $line = $string->getStartLine();

        return array_any($methods, static fn (ClassMethod $method): bool => $line >= $method->getStartLine() && $line <= $method->getEndLine());
    }
}
