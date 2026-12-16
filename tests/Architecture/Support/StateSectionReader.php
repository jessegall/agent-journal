<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Comment;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use RuntimeException;

/**
 * The sections of an actor state's methods: the constructor and the state's own methods unmarked, then Lifecycle
 * (onEnter, onExit), Hooks (the #[Hook] methods), Events (the on... methods that take one event) and Internals (the
 * private and protected methods), each under its divider.
 */
final class StateSectionReader
{
    /**
     * The marked sections in their order.
     */
    public const array SECTIONS = [
        'Lifecycle',
        'Hooks',
        'Events',
        'Internals',
    ];

    /**
     * The lifecycle.
     */
    private const array LIFECYCLE = [
        'onEnter',
        'onExit',
    ];

    /**
     * The divider.
     */
    private const string DIVIDER = '/^\s*\/\/ -+\[ (\w+) \]-+\s*$/';

    /**
     * Whether the class is an actor state: it extends ActorState.
     */
    public static function isState(Class_ $class): bool
    {
        return $class->extends?->getLast() === 'ActorState';
    }

    /**
     * The section the method belongs in; empty for the unmarked top.
     */
    public static function sectionOf(ClassMethod $method): string
    {
        $name = $method->name->toString();

        return match (true) {
            ! $method->isPublic() => 'Internals',
            in_array($name, self::LIFECYCLE, true) => 'Lifecycle',
            self::isHook($method) => 'Hooks',
            str_starts_with($name, 'on') && count($method->params) === 1 => 'Events',
            default => '',
        };
    }

    /**
     * Each method of the state that stands outside its section or out of the sections' order, as "line<TAB>fault".
     *
     * @param  Class_  $class
     * @return list<string>
     */
    public static function faultsOf(Class_ $class): array
    {
        $faults = [];
        $current = '';
        $reached = -1;
        $used = array_unique(array_filter(array_map(self::sectionOf(...), $class->getMethods())));
        $hasSections = count($used) > 1;

        foreach ($class->getMethods() as $method) {
            $current = self::dividerAbove($method) ?? $current;
            $wanted = $hasSections ? self::sectionOf($method) : '';
            $position = $wanted === '' ? -1 : (int) array_search($wanted, self::SECTIONS, true);

            if ($wanted !== $current) {
                $faults[] = "{$method->getStartLine()}\t{$method->name}() belongs in ".($wanted === '' ? 'the unmarked top' : $wanted);
            } elseif ($position < $reached) {
                $faults[] = "{$method->getStartLine()}\t{$method->name}() stands below a later section";
            }

            $reached = max($reached, $position);
        }

        return $faults;
    }

    /**
     * The source with the state's methods in their sections, each section under its divider; a member below the first
     * method is refused, since it cannot move with the methods.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @return string
     *
     * @throws RuntimeException
     */
    public static function sorted(string $source, Class_ $class): string
    {
        $methods = $class->getMethods();

        if ($methods === []) {
            return $source;
        }

        foreach ($class->stmts as $member) {
            if (! $member instanceof ClassMethod && $member->getStartLine() > $methods[0]->getStartLine()) {
                throw new RuntimeException("A member below the first method stays put: line {$member->getStartLine()}");
            }
        }

        $top = [];
        $sections = array_fill_keys(self::SECTIONS, []);

        foreach ($methods as $method) {
            $section = self::sectionOf($method);
            $text = self::textOf($source, $method);

            if ($section === '') {
                $top[] = $text;
            } else {
                $sections[$section][] = $text;
            }
        }

        $pieces = $top;

        $used = array_filter($sections);

        foreach ($used as $name => $texts) {
            $divider = count($used) > 1 ? "    // ----------[ {$name} ]----------\n\n" : '';

            $pieces[] = $divider.implode("\n\n", $texts);
        }

        $first = self::startOf($methods[0], true);
        $start = strrpos(substr($source, 0, $first), "\n") + 1;
        $end = end($methods)->getEndFilePos() + 1;

        return substr($source, 0, $start).implode("\n\n", $pieces).substr($source, $end);
    }

    /**
     * Whether the method answers a hook: it carries #[Hook].
     */
    private static function isHook(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Hook') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The name of the divider right above the method, among its comments; none when it has none.
     */
    private static function dividerAbove(ClassMethod $method): string|null
    {
        $name = null;

        foreach ($method->getComments() as $comment) {
            if (preg_match(self::DIVIDER, $comment->getText(), $match) === 1) {
                $name = $match[1];
            }
        }

        return $name;
    }

    /**
     * The method's text with its doc comment and its own comments, the dividers above it left out, indented as written.
     */
    private static function textOf(string $source, ClassMethod $method): string
    {
        $start = self::startOf($method, false);
        $lineStart = strrpos(substr($source, 0, $start), "\n") + 1;

        return substr($source, $lineStart, $method->getEndFilePos() + 1 - $lineStart);
    }

    /**
     * Where the method's text starts: its first comment, a divider counted only when asked.
     */
    private static function startOf(ClassMethod $method, bool $countsDividers): int
    {
        foreach ($method->getComments() as $comment) {
            if ($countsDividers || preg_match(self::DIVIDER, $comment->getText()) !== 1) {
                return $comment->getStartFilePos();
            }
        }

        return $method->getStartFilePos();
    }
}
