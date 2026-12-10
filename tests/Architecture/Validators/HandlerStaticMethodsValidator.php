<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Tools\HandlerStaticMethods;

/**
 * Which class extends which, which is a command handler, which uses which trait and which static methods each declares,
 * leaving out a narrowing an attribute names as self::method(...); faultsOf() joins every file's facts into the
 * static methods of command handlers, their base classes and their traits.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class HandlerStaticMethodsValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-static-methods:1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $facts = [];
        /** @var list<Stmt\Class_|Stmt\Trait_> $types */
        $types = NodeIndex::find($file->statements, self::isClassOrTrait(...));

        foreach ($types as $type) {
            array_push($facts, ...$this->factsOf($type));
        }

        return $facts;
    }

    public function message(): string
    {
        return 'Make each an instance method called with $this->: php tools/refactor handler-static-methods --apply';
    }

    /**
     * The static methods, as 'Class::method', of every command handler, its base classes and every trait they use.
     *
     * @param  array<string, list<string>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        $facts = array_merge(...array_values($factsByFile));
        $parents = [];
        $traits = [];
        $statics = [];
        $handlers = [];

        foreach ($facts as $fact) {
            $words = explode(' ', $fact);

            match ($words[0]) {
                'extends' => $parents[$words[1]] = $words[2],
                'uses' => $traits[$words[1]][] = $words[2],
                'static' => $statics[$words[1]][] = $words[2],
                default => $handlers[$words[1]] = true,
            };
        }

        $judged = self::handlerWorld($parents, $traits, $handlers);
        $findings = [];

        foreach (array_keys($judged) as $type) {
            foreach ($statics[$type] ?? [] as $method) {
                $findings[] = "{$type}::{$method}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * Every class and trait a handler is made of: the handlers, the classes they extend, and the traits any of them
     * uses, through traits that use traits.
     *
     * @param  array<string, string>  $parents
     * @param  array<string, list<string>>  $traits
     * @param  array<string, true>  $handlers
     * @return array<string, true>
     */
    public static function handlerWorld(array $parents, array $traits, array $handlers): array
    {
        $world = [];
        $pending = array_keys($handlers);

        foreach (array_keys($parents) as $child) {
            if (self::descendsFromAny($child, $parents, $handlers)) {
                $pending[] = $child;
            }
        }

        while ($pending !== []) {
            $type = array_pop($pending);

            if (isset($world[$type])) {
                continue;
            }

            $world[$type] = true;
            array_push($pending, ...($traits[$type] ?? []));

            if (isset($parents[$type])) {
                $pending[] = $parents[$type];
            }
        }

        return $world;
    }

    /**
     * @param  array<string, string>  $parents
     * @param  array<string, true>  $handlers
     */
    private static function descendsFromAny(string $type, array $parents, array $handlers): bool
    {
        for ($current = $type; isset($parents[$current]); $current = $parents[$current]) {
            if (isset($handlers[$parents[$current]])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function factsOf(Stmt\Class_|Stmt\Trait_ $type): array
    {
        $name = $type->namespacedName?->toString() ?? (string) $type->name;
        $facts = [];

        if ($type instanceof Stmt\Class_ && $type->extends !== null) {
            $facts[] = "extends {$name} {$type->extends->toString()}";
        }

        if ($type instanceof Stmt\Class_ && $this->isHandler($type)) {
            $facts[] = "handler {$name}";
        }

        foreach ($type->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $facts[] = "uses {$name} {$trait->toString()}";
            }
        }

        $namedByAttributes = $this->methodsNamedByAttributes($type);

        foreach ($type->getMethods() as $method) {
            $methodName = $method->name->toString();

            if ($method->isStatic() && ! in_array($methodName, $namedByAttributes, true)) {
                $facts[] = "static {$name} {$methodName}";
            }
        }

        return $facts;
    }

    private function isHandler(Stmt\Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if ($interface->getLast() === 'CommandHandler') {
                return true;
            }
        }

        return false;
    }

    /**
     * The methods of the type an attribute names as self::method(...) or static::method(...).
     *
     * @return list<string>
     */
    private function methodsNamedByAttributes(Stmt\Class_|Stmt\Trait_ $type): array
    {
        $attributes = NodeIndex::findInstanceOf([$type], Node\Attribute::class);
        $calls = NodeIndex::findInstanceOf($attributes, Expr\StaticCall::class);
        $names = [];

        foreach ($calls as $call) {
            if (self::isSelfCall($call)) {
                $names[] = $call->name->toString();
            }
        }

        return $names;
    }

    /**
     * Whether the call is self::method() or static::method().
     *
     * @phpstan-assert-if-true Node\Identifier $call->name
     */
    public static function isSelfCall(Expr\StaticCall $call): bool
    {
        $isNamed = $call->class instanceof Node\Name;
        $isSelfClass = $isNamed && in_array($call->class->toLowerString(), ['self', 'static'], true);

        return $isSelfClass && $call->name instanceof Node\Identifier;
    }

    private static function isClassOrTrait(Node $node): bool
    {
        return $node instanceof Stmt\Class_ || $node instanceof Stmt\Trait_;
    }

    // ----------[ Tests ]----------

    /**
     * A command handler, the classes it extends and every trait they use declare no static method: each is an instance
     * method called with $this->. Only a narrowing a #[Scoped] attribute names as self::method(...) stays static.
     * php tools/refactor handler-static-methods --apply rewrites them.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a static method of a handler its base or its traits is found', ['tests/Fixtures/HandlerStaticMethods'], ['extends Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler', 'uses Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\LabelsNotes', 'uses Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\ResolvesNotes', 'static Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler isArchivable', 'static Tests\Fixtures\HandlerStaticMethods\FormatsNotes trimmed', 'handler Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler', 'static Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler noteKeyOf', 'uses Tests\Fixtures\HandlerStaticMethods\NoteFormatter Tests\Fixtures\HandlerStaticMethods\FormatsNotes', 'static Tests\Fixtures\HandlerStaticMethods\NoteFormatter titleOf', 'uses Tests\Fixtures\HandlerStaticMethods\ResolvesNotes Tests\Fixtures\HandlerStaticMethods\ValidatesNotes', 'static Tests\Fixtures\HandlerStaticMethods\ResolvesNotes notesOf', 'static Tests\Fixtures\HandlerStaticMethods\ValidatesNotes isChecked']), new FixtureCase('the tool leaves the fixtures with nothing to find', ['tests/Fixtures/HandlerStaticMethods'], ['extends Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler', 'uses Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\LabelsNotes', 'uses Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\ResolvesNotes', 'static Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler isArchivable', 'static Tests\Fixtures\HandlerStaticMethods\FormatsNotes trimmed', 'handler Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler', 'static Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler noteKeyOf', 'uses Tests\Fixtures\HandlerStaticMethods\NoteFormatter Tests\Fixtures\HandlerStaticMethods\FormatsNotes', 'static Tests\Fixtures\HandlerStaticMethods\NoteFormatter titleOf', 'uses Tests\Fixtures\HandlerStaticMethods\ResolvesNotes Tests\Fixtures\HandlerStaticMethods\ValidatesNotes', 'static Tests\Fixtures\HandlerStaticMethods\ResolvesNotes notesOf', 'static Tests\Fixtures\HandlerStaticMethods\ValidatesNotes isChecked']), new FixtureCase('no command handler or its traits declare a static method', ['tests/Fixtures/HandlerStaticMethods'], ['extends Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler', 'uses Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\LabelsNotes', 'uses Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler Tests\Fixtures\HandlerStaticMethods\ResolvesNotes', 'static Tests\Fixtures\HandlerStaticMethods\ArchiveNoteHandler isArchivable', 'static Tests\Fixtures\HandlerStaticMethods\FormatsNotes trimmed', 'handler Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler', 'static Tests\Fixtures\HandlerStaticMethods\NoteCommandHandler noteKeyOf', 'uses Tests\Fixtures\HandlerStaticMethods\NoteFormatter Tests\Fixtures\HandlerStaticMethods\FormatsNotes', 'static Tests\Fixtures\HandlerStaticMethods\NoteFormatter titleOf', 'uses Tests\Fixtures\HandlerStaticMethods\ResolvesNotes Tests\Fixtures\HandlerStaticMethods\ValidatesNotes', 'static Tests\Fixtures\HandlerStaticMethods\ResolvesNotes notesOf', 'static Tests\Fixtures\HandlerStaticMethods\ValidatesNotes isChecked'])];
            }

            private const string FIXTURES = 'tests/Fixtures/HandlerStaticMethods';

            private const string HOW_TO_FIX = 'Make each an instance method called with $this->, '
                .'or run php tools/refactor handler-static-methods --apply:';

            public function test_a_static_method_of_a_handler_its_base_or_its_traits_is_found(): void
            {
                $prefix = 'Tests\\Fixtures\\HandlerStaticMethods\\';

                $this->assertSame(
                    [
                        "{$prefix}ArchiveNoteHandler::isArchivable",
                        "{$prefix}NoteCommandHandler::noteKeyOf",
                        "{$prefix}ResolvesNotes::notesOf",
                        "{$prefix}ValidatesNotes::isChecked",
                    ],
                    self::faultsIn([self::FIXTURES]),
                );
            }

            public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
            {
                $found = self::findingsAfterTool(new HandlerStaticMethods(), HandlerStaticMethodsValidator::class, [self::FIXTURES]);

                $this->assertSame([], HandlerStaticMethodsValidator::faultsOf([$found]));
            }

            public function test_no_command_handler_or_its_traits_declare_a_static_method(): void
            {
                $found = self::faultsIn(['app', ...self::domainFolders()]);

                $this->assertNoResults($found, self::HOW_TO_FIX);
            }

            /**
             * @param  list<string>  $paths
             * @return list<string>
             */
            private static function faultsIn(array $paths): array
            {
                $facts = self::validatorFindings(HandlerStaticMethodsValidator::class, $paths);

                return HandlerStaticMethodsValidator::faultsOf($facts);
            }

            /**
             * The code folders of the domains, relative to the project.
             *
             * @return list<string>
             */
            private static function domainFolders(): array
            {
                $root = base_path().'/';

                return array_map(static fn (string $folder) => str_replace($root, '', $folder), DomainFileReader::domainCode());
            }
        };
    }
}
