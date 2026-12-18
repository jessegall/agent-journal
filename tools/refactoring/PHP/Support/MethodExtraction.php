<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * What the tools that move code into a private method share: where a node stands, the variables it reads, the
 * questions for their types, and those types written as PHP and as docs.
 */
final class MethodExtraction
{
    /**
     * The statement in a list of statements that holds the node, where a dump can go before it.
     */
    public static function statementOf(Node $node): Stmt|null
    {
        for ($child = $node, $parent = $node->getAttribute('parent'); $parent !== null; $child = $parent, $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Expr\ArrowFunction) {
                return null;
            }

            $isListed = $child instanceof Stmt && property_exists($parent, 'stmts') && is_array($parent->stmts)
                && in_array($child, $parent->stmts, true);

            if ($isListed && ! $child instanceof Stmt\ElseIf_ && ! $child instanceof Stmt\Else_) {
                return $child;
            }
        }

        return null;
    }

    /**
     * Whether the class has the method from a parent, such as a form request's after() hook.
     */
    public static function isInherited(Stmt\Class_|Stmt\Trait_|Stmt\Enum_ $class, string $name): bool
    {
        $type = $class->namespacedName?->toString();

        return $type !== null && class_exists($type) && method_exists($type, $name);
    }

    /**
     * @param  Node  $node
     * @return Stmt\Class_|Stmt\Trait_|Stmt\Enum_|null
     */
    public static function classOf(Node $node): Stmt\Class_|Stmt\Trait_|Stmt\Enum_|null
    {
        for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Stmt\Class_ || $parent instanceof Stmt\Trait_ || $parent instanceof Stmt\Enum_) {
                return $parent;
            }
        }

        return null;
    }

    /**
     * @param  Node  $node
     * @return Stmt\ClassMethod|null
     */
    public static function enclosingMethodOf(Node $node): Stmt\ClassMethod|null
    {
        for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Stmt\ClassMethod) {
                return $parent;
            }
        }

        return null;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    public static function isInStaticClosure(Node $node): bool
    {
        for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
            if (($parent instanceof Expr\Closure || $parent instanceof Expr\ArrowFunction) && $parent->static) {
                return true;
            }
        }

        return false;
    }

    /**
     * The variables the node reads from around it, in the order they first appear.
     *
     * @param  Node  $node
     * @return list<string>
     */
    public static function variablesIn(Node $node): array
    {
        $names = [];

        foreach (new NodeFinder()->findInstanceOf([$node], Expr\Variable::class) as $variable) {
            if (is_string($variable->name) && $variable->name !== 'this' && ! self::isBoundInside($variable, $node)) {
                $names[$variable->name] = true;
            }
        }

        return array_keys($names);
    }

    /**
     * Whether a closure or arrow function inside the node binds the variable as its own parameter.
     */
    private static function isBoundInside(Expr\Variable $variable, Node $node): bool
    {
        for ($parent = $variable->getAttribute('parent'); $parent !== null && $parent !== $node; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Expr\Closure || $parent instanceof Expr\ArrowFunction) {
                foreach ($parent->params as $parameter) {
                    if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $variable->name) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param  string  $code
     * @param  int  $position
     * @return string
     */
    public static function indentAt(string $code, int $position): string
    {
        $lineStart = (int) strrpos(substr($code, 0, $position), "\n") + 1;

        return MatchRemover::remove('/\S.*$/s', substr($code, $lineStart, $position - $lineStart));
    }

    /**
     * @param  string  $code
     * @param  Node  $node
     * @return string
     */
    public static function textOf(string $code, Node $node): string
    {
        return substr($code, $node->getStartFilePos(), $node->getEndFilePos() - $node->getStartFilePos() + 1);
    }

    /**
     * The text moved into the method, its continuation lines indented for the method body.
     */
    public static function oneLevel(string $text): string
    {
        $lines = explode("\n", $text);

        if (count($lines) === 1) {
            return $text;
        }

        $indents = array_map(fn (string $line) => strlen($line) - strlen(ltrim($line)), array_filter(array_slice($lines, 1), fn (string $line) => Option::fromValue(trim($line))->isDefined()));
        $least = $indents === [] ? 0 : min($indents);

        return implode("\n", [
            $lines[0],
            ...array_map(fn (string $line) => '            '.substr($line, $least), array_slice($lines, 1)),
        ]);
    }

    /**
     * The native type PHPStan's description comes down to, its doc type when the native one says less, and the classes
     * it names.
     *
     * @param  string  $described
     * @return array{string, string|null, list<string>}
     */
    public static function nativeTypeOf(string $described): array
    {
        // A method's template type, such as TModel of Model (method ...), is written as its bound.
        $described = (string) preg_replace('/\b[A-Z]\w* of ([\w\\\\]+) \((?:[^()]|\(\))*\)/', '$1', $described);
        // A subtracted type, such as mixed~false, is no type a doc comment can write: its base stands for it.
        $described = MatchRemover::remove('/~(\([^()]*(?:\([^()]*\)[^()]*)*\)|[\w\\\\]+)/', $described);
        $natives = [];

        preg_match_all('/\\\\?[A-Z][A-Za-z0-9_]*(?:\\\\[A-Za-z0-9_]+)+/', $described, $named);

        $classes = array_map(ltrim(?, '\\'), $named[0]);

        foreach (self::unionPieces($described) as $piece) {
            $piece = (string) preg_replace('/^(static|\$this)\((.+)\)$/', '$2', $piece);
            $base = MatchRemover::remove('/[<{(].*$/s', $piece);

            $native = match (true) {
                $piece === 'null' => 'null',
                preg_match('/^(int|positive-int|negative-int|non-negative-int|non-positive-int|-?\d+)$/', $base) === 1 => 'int',
                $base === 'float' || preg_match('/^-?\d+\.\d+$/', $base) === 1 => 'float',
                preg_match('/^(string|non-empty-string|non-falsy-string|numeric-string|literal-string|lowercase-string|class-string|truthy-string)$/', $base) === 1, str_starts_with($piece, "'") => 'string',
                in_array($base, ['bool', 'true', 'false'], true) => $base,
                in_array($base, ['array', 'list', 'non-empty-array', 'non-empty-list'], true) => 'array',
                in_array($base, ['mixed', 'object', 'callable', 'iterable', 'void', 'never'], true) => $base,
                $base === 'Closure' => 'Closure',
                preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_\\\\]*$/', $base) === 1 => ltrim($base, '\\'),
                default => 'mixed',
            };

            if (str_contains($native, '\\') || ctype_upper($native[0])) {
                $classes[] = $native;

                $native = self::shortName($native);
            }

            $natives[$native] = true;
        }

        $names = array_keys($natives);

        if (isset($natives['mixed'])) {
            $names = ['mixed'];
        }

        if (isset($natives['bool']) || isset($natives['true'], $natives['false'])) {
            $names = [
                ...array_values(array_diff($names, ['true', 'false', 'bool'])),
                'bool',
            ];
        }

        $nativeText = implode('|', $names);

        // A choice of literals, such as 'Edit'|'Write', says no more than its native type for a method's own result.
        $plainPieces = array_values(array_unique(array_map(
            fn (string $piece) => self::literalTypeOf($piece) ?? self::scalarTypeOf($piece) ?? self::documentOf($piece),
            self::unionPieces($described),
        )));

        $plainDescription = implode('|', $plainPieces);
        $documentation = $plainDescription === $nativeText || $nativeText === 'mixed' ? null : $plainDescription;

        return [
            $nativeText,
            $documentation,
            $classes,
        ];
    }

    /**
     * The native type of a literal, such as string for 'Edit'; none for anything else.
     */
    private static function literalTypeOf(string $piece): string|null
    {
        return match (true) {
            str_starts_with($piece, "'") => 'string',
            preg_match('/^-?\\d+$/', $piece) === 1 => 'int',
            default => null,
        };
    }

    /**
     * The plain scalar a refined one comes down to, such as string for non-empty-string or int for int<0, max>; a doc
     * comment keeps only what the native type cannot say.
     */
    private static function scalarTypeOf(string $piece): string|null
    {
        $base = MatchRemover::remove('/<.*$/s', $piece);

        return match (true) {
            preg_match('/^(int|positive-int|negative-int|non-negative-int|non-positive-int)$/', $base) === 1 => 'int',
            preg_match('/^(non-empty-string|non-falsy-string|numeric-string|literal-string|lowercase-string|truthy-string)$/', $base) === 1 => 'string',
            default => null,
        };
    }

    /**
     * The described type with each class written by its short name, as the file imports it.
     */
    public static function documentOf(string $described): string
    {
        return (string) preg_replace_callback('/\\\\?[A-Z][A-Za-z0-9_]*(\\\\[A-Za-z0-9_]+)+/', fn (array $match) => self::shortName($match[0]), $described);
    }

    /**
     * @param  string  $class
     * @return string
     */
    private static function shortName(string $class): string
    {
        $pieces = explode('\\', $class);

        return end($pieces);
    }

    /**
     * The parts of a union, split only at its top level.
     *
     * @param  string  $described
     * @return list<string>
     */
    private static function unionPieces(string $described): array
    {
        $pieces = [];
        $depth = 0;
        $current = [];

        foreach (str_split($described) as $character) {
            $depth += match ($character) {
                '<', '{', '(' => 1,
                '>', '}', ')' => -1,
                default => 0,
            };

            if ($character === '|' && $depth === 0) {
                $pieces[] = trim(implode($current));

                $current = [];

                continue;
            }

            $current[] = $character;
        }

        $pieces[] = trim(implode($current));

        return $pieces;
    }
}
