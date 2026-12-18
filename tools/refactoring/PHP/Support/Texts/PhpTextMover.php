<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use Generator;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyHook;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\Property;
use Spatie\LaravelData\Attributes\Computed;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Puts the lookup of its key in the place of each text in PHP. A constant that only holds a text goes, and each use of it becomes the
 * lookup. A property with a text as its value gets it when it is read. An attribute, which can look nothing up, holds the key.
 */
final readonly class PhpTextMover
{
    /**
     * The mark on a use of a constant, with the lookup that came in its place, for a text that holds the use.
     */
    private const string REPLACEMENT = 'replacement';

    /**
     * The mark on a constant that went.
     */
    private const string REPLACED = 'isReplaced';

    /**
     * @param  CodebaseTree  $tree
     * @param  array<string, TreeFile>  $files  the files that hold the texts, by their path
     */
    public function __construct(
        private CodebaseTree $tree,
        private array $files,
    ) {}

    /**
     * Moves the texts, and gives back those that only got their key, whose lookup is written by hand.
     *
     * @param  list<ProjectText>  $texts
     * @return list<ProjectText>
     */
    public function move(array $texts): array
    {
        $constants = [];
        $placedTexts = self::placedTextsOf($texts);

        foreach ($placedTexts as [$text, $position]) {
            $constant = $position->getAttribute('parent');

            if ($constant instanceof Const_ && $constant->getAttribute('parent') instanceof ClassConst) {
                foreach (PhpTextReader::classAround($constant) as $class) {
                    $constants[$constant->name->toString()][$class] = [
                        $text,
                        $constant,
                    ];
                }
            }
        }

        $this->replaceConstants($constants);

        $left = [];

        foreach ($placedTexts as [$text, $position]) {
            $isMoved = $this->moveText($this->files[$text->path], $text, $position);

            if (! $isMoved) {
                $left[] = $text;
            }
        }

        return $left;
    }

    /**
     * Each text with the node it stands at in its PHP file.
     *
     * @param  list<ProjectText>  $texts
     * @return list<array{ProjectText, Node}>
     */
    private static function placedTextsOf(array $texts): array
    {
        $placedTexts = [];

        foreach ($texts as $text) {
            if ($text->position instanceof Node) {
                $placedTexts[] = [
                    $text,
                    $text->position,
                ];
            }
        }

        return $placedTexts;
    }

    /**
     * Replaces the text at its position in its file; false when it only got its key.
     */
    private function moveText(TreeFile $file, ProjectText $text, Node $position): bool
    {
        $holder = self::fixedValueAround($position);

        if ($holder === null) {
            $file->replace($position, self::translationOf($text));

            return true;
        }

        $property = $holder->getAttribute('parent');

        if ($holder instanceof PropertyItem && $property instanceof Property && $holder->default === $position && $property->isPublic() && ! $property->isStatic()) {
            $this->translateOnRead($file, $property, $text);

            return true;
        }

        if ($holder instanceof Const_ && $holder->getAttribute(self::REPLACED) === true) {
            return true;
        }

        $file->replace($position, new String_($text->key));

        return $holder instanceof Attribute;
    }

    /**
     * Gives the property its text by a lookup each time it is read.
     */
    private function translateOnRead(TreeFile $file, Property $property, ProjectText $text): void
    {
        $property->props[0]->default = null;

        $property->hooks = [new PropertyHook('get', self::translationOf($text))];

        $property->attrGroups[] = new AttributeGroup([new Attribute(new Name('Computed'))]);

        $file->import(Computed::class);

        $file->markChanged();
    }

    /**
     * Puts the lookup in the place of each use of the constants, and takes the constants away that no fixed value uses.
     *
     * @param  array<string, array<string, array{ProjectText, Const_}>>  $constants  each text and its constant, by the
     *                                                                               constant's name and its class
     */
    private function replaceConstants(array $constants): void
    {
        $uses = [];

        foreach ($this->filesUsing(array_keys($constants)) as $file) {
            foreach ($file->nodesOf(Expr\ClassConstFetch::class) as $fetch) {
                if (! $fetch->name instanceof Identifier) {
                    continue;
                }

                $name = $fetch->name->toString();
                $class = isset($constants[$name]) ? $this->declaringClassOf($fetch, $constants[$name]) : null;

                if ($class !== null) {
                    $uses["{$class}::{$name}"][] = [
                        $file,
                        $fetch,
                    ];
                }
            }
        }

        foreach ($constants as $name => $textsByClass) {
            foreach ($textsByClass as $class => [$text, $constant]) {
                $this->replaceConstant($text, $constant, $uses["{$class}::{$name}"] ?? []);
            }
        }
    }

    /**
     * The files that hold one of the names, those with the texts themselves first, as each is changed in one copy only.
     *
     * @param  list<string>  $names
     * @return Generator<string, TreeFile>
     */
    private function filesUsing(array $names): Generator
    {
        yield from $this->files;

        foreach ($this->tree->files($names) as $file) {
            if (! isset($this->files[$file->path])) {
                yield $file->path => $file;
            }
        }
    }

    /**
     * Replaces one constant, unless a value that is fixed in the code uses it.
     *
     * @param  ProjectText  $text
     * @param  Const_  $constant
     * @param  list<array{TreeFile, Expr\ClassConstFetch}>  $uses
     */
    private function replaceConstant(ProjectText $text, Const_ $constant, array $uses): void
    {
        $statement = $constant->getAttribute('parent');
        $isFixed = array_any($uses, static fn (array $use): bool => self::fixedValueAround($use[1]) !== null);

        if ($isFixed || count($statement->consts) > 1) {
            return;
        }

        foreach ($uses as [$file, $fetch]) {
            $translation = self::translationOf($text);

            $fetch->setAttribute(self::REPLACEMENT, $translation);

            $file->replace($fetch, $translation);
        }

        $class = $statement->getAttribute('parent');

        $class->stmts = array_values(array_filter($class->stmts, static fn (Node $member): bool => $member !== $statement));

        $constant->setAttribute(self::REPLACED, true);

        $this->files[$text->path]->markChanged();
    }

    /**
     * Which of the classes declares the constant that is read; null for none of them.
     *
     * @param  Expr\ClassConstFetch  $fetch
     * @param  array<string, array{ProjectText, Const_}>  $textsByClass
     * @return string|null
     */
    private function declaringClassOf(Expr\ClassConstFetch $fetch, array $textsByClass): string|null
    {
        if (! $fetch->class instanceof Name) {
            return null;
        }

        $written = CodebaseTree::resolvedNameOf($fetch->class);

        if (in_array($written, ['self', 'static'], true)) {
            foreach (PhpTextReader::classAround($fetch) as $class) {
                return self::declaringAncestorOf($class, $textsByClass);
            }

            return null;
        }

        return self::declaringAncestorOf($written, $textsByClass);
    }

    /**
     * The class or the class it extends that declares one of the constants; null when none does.
     *
     * @param  string  $class
     * @param  array<string, array{ProjectText, Const_}>  $textsByClass
     * @return string|null
     */
    private static function declaringAncestorOf(string $class, array $textsByClass): string|null
    {
        return array_find(PhpTextReader::ancestorsOf($class), static fn (string $ancestor): bool => isset($textsByClass[$ancestor]));
    }

    /**
     * The constant, attribute, parameter or property around the node whose value is fixed in the code; null for code that runs.
     */
    private static function fixedValueAround(Node $node): Node|null
    {
        while ($node !== null && ! $node instanceof FunctionLike) {
            if ($node instanceof Const_ || $node instanceof Attribute || $node instanceof Param || $node instanceof PropertyItem) {
                return $node;
            }

            $node = $node->getAttribute('parent');
        }

        return null;
    }

    /**
     * The call that looks the text up.
     */
    private static function translationOf(ProjectText $text): Expr\FuncCall
    {
        $arguments = [new Arg(new String_($text->key))];
        $values = [];

        foreach ($text->arguments as $name => $value) {
            $values[] = new ArrayItem($value->getAttribute(self::REPLACEMENT, $value), new String_($name));
        }

        if ($values !== []) {
            $arguments[] = new Arg(new Expr\Array_($values, ['kind' => Expr\Array_::KIND_SHORT]));
        }

        return new Expr\FuncCall(new Name('__'), $arguments);
    }
}
