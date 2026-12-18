<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Interface_;

/**
 * What each of the project's classes, interfaces and traits extends, implements or uses, read from the tree only for
 * the types asked about and never loaded, so a type whose code does not fit yet is still known.
 */
final class TypeFamilyIndex
{
    /**
     * Every type above each type asked about, worked out once.
     *
     * @var array<string, list<string>>
     */
    private array $ancestors = [];

    public function __construct(
        private readonly CodebaseTree $tree,
    ) {}

    /**
     * Whether the type stands below the other, by extends, implements or use, at any depth.
     */
    public function isBelow(string $type, string $ancestor): bool
    {
        return in_array($ancestor, $this->ancestorsOf($type), true);
    }

    /**
     * Every type above the type, all the way up; types outside the project end the climb.
     *
     * @param  string  $type
     * @return list<string>
     */
    public function ancestorsOf(string $type): array
    {
        if (isset($this->ancestors[$type])) {
            return $this->ancestors[$type];
        }

        $this->ancestors[$type] = [];

        $declaration = $this->tree->classDeclaration($type);
        $found = [];

        foreach ($declaration === null ? [] : self::relatedOf($declaration) as $parent) {
            $found = [
                ...$found,
                $parent,
                ...$this->ancestorsOf($parent),
            ];
        }

        return $this->ancestors[$type] = array_values(array_unique($found));
    }

    /**
     * The named classes that use the trait themselves.
     *
     * @param  string  $trait
     * @return list<string>
     */
    public function usersOf(string $trait): array
    {
        $users = [];

        foreach ($this->tree->nodesOf(ClassLike::class, ClassNameText::shortName($trait)) as [, $type]) {
            $name = $type->namespacedName?->toString();
            $isUser = $name !== null && in_array($trait, self::relatedOf($type), true);

            if ($isUser) {
                $users[] = $name;
            }
        }

        return $users;
    }

    /**
     * Every type above the declaration, anonymous classes included, all the way up.
     *
     * @param  ClassLike  $type
     * @return list<string>
     */
    public function ancestorsOfDeclaration(ClassLike $type): array
    {
        $found = [];

        foreach (self::relatedOf($type) as $parent) {
            $found = [
                ...$found,
                $parent,
                ...$this->ancestorsOf($parent),
            ];
        }

        return array_values(array_unique($found));
    }

    /**
     * The types the declaration extends, implements or uses.
     *
     * @param  ClassLike  $type
     * @return list<string>
     */
    private static function relatedOf(ClassLike $type): array
    {
        $names = match (true) {
            $type instanceof Class_ => [
                ...($type->extends === null ? [] : [$type->extends]),
                ...$type->implements,
            ],
            $type instanceof Interface_ => $type->extends,
            default => [],
        };

        foreach ($type->getTraitUses() as $use) {
            array_push($names, ...$use->traits);
        }

        return array_values(array_map(self::fullNameOf(...), $names));
    }

    /**
     * The full name a name stands for in its file.
     */
    private static function fullNameOf(Name $name): string
    {
        return $name->getAttribute('resolvedName', $name)->toString();
    }
}
