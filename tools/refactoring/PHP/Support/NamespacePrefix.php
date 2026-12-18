<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;

/**
 * How a file writes a class through its namespace when the class's own short name is taken: the shortest ending of
 * the namespace whose first word the file leaves free, and the namespace the file imports for it.
 */
final class NamespacePrefix
{
    /**
     * The words the file names the namespace with: none of them when it is the file's own, the rest of it when it lies
     * inside the file's own, otherwise its shortest ending whose first word the file leaves free, such as Bus and
     * Contracts when Contracts is taken; none when every ending is taken.
     *
     * @param  TreeFile  $file
     * @param  string  $parent
     * @return Option<list<string>>
     */
    public static function of(TreeFile $file, string $parent): Option
    {
        $namespace = $file->namespaceName();

        if ($namespace->isSameAs(Option::fromValue($parent))) {
            return new Some([]);
        }

        foreach ($namespace->filter(self::holds(?, $parent)) as $prefix) {
            $rest = substr($parent, strlen($prefix) + 1);

            return new Some(explode('\\', $rest));
        }

        $segments = explode('\\', $parent);

        for ($length = 1; $length < count($segments); $length++) {
            $ending = array_slice($segments, -$length);
            $imported = implode('\\', array_slice($segments, 0, count($segments) - $length + 1));

            if (self::isFreeFor($file, $ending[0], $imported)) {
                return new Some($ending);
            }
        }

        return new None();
    }

    /**
     * The namespace the file imports to write the prefix: the namespace cut after the prefix's first word.
     *
     * @param  string  $parent
     * @param  list<string>  $prefix
     * @return string
     */
    public static function importedNamespaceOf(string $parent, array $prefix): string
    {
        $segments = explode('\\', $parent);
        $tail = array_slice($prefix, 1);
        $kept = array_slice($segments, 0, count($segments) - count($tail));

        return implode('\\', $kept);
    }

    /**
     * Whether the namespace lies outside the file's own, so the file imports it.
     */
    public static function isOutsideFileNamespace(TreeFile $file, string $parent): bool
    {
        $namespace = $file->namespaceName();
        $isSameNamespace = $namespace->isSameAs(Option::fromValue($parent));
        $isInside = $namespace->filter(self::holds(?, $parent))->isDefined();

        return ! $isSameNamespace && ! $isInside;
    }

    /**
     * Whether the namespace holds the other one inside it.
     */
    private static function holds(string $namespace, string $parent): bool
    {
        return str_starts_with($parent, "{$namespace}\\");
    }

    /**
     * Whether the short name is free in the file, or already stands for the namespace.
     */
    public static function isFreeFor(TreeFile $file, string $short, string $namespace): bool
    {
        $taken = $file->imports()[strtolower($short)] ?? $namespace;

        return $taken === $namespace && ! self::declaresClass($file, $short);
    }

    /**
     * Whether the class's short name already stands for another class in the file.
     */
    public static function isShortNameTaken(TreeFile $file, string $class): bool
    {
        $short = ClassNameText::shortName($class);

        return ! self::isFreeFor($file, $short, $class);
    }

    /**
     * Takes an import out of its use statement, and the statement out of the file when it held only that.
     */
    public static function removeImport(TreeFile $file, UseItem $item): void
    {
        foreach ($file->nodesOf(Use_::class) as $use) {
            $kept = array_values(array_filter($use->uses, static fn (UseItem $other): bool => $other !== $item));

            if (count($kept) === count($use->uses)) {
                continue;
            }

            if ($kept === []) {
                self::removeStatement($file, $use);
            } else {
                $use->uses = $kept;
            }
        }
    }

    /**
     * Whether the file declares a class, interface, trait or enum of the name.
     */
    private static function declaresClass(TreeFile $file, string $name): bool
    {
        foreach ($file->nodesOf(ClassLike::class) as $class) {
            if (strcasecmp((string) $class->name, $name) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Removes the use statement from the file's namespace or top level.
     */
    private static function removeStatement(TreeFile $file, Use_ $use): void
    {
        $namespace = $file->namespaceNode();

        if ($namespace === null) {
            $file->statements = array_values(array_filter($file->statements, static fn (Node $statement): bool => $statement !== $use));

            return;
        }

        $namespace->stmts = array_values(array_filter($namespace->stmts, static fn (Node $statement): bool => $statement !== $use));
    }
}
