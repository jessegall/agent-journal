<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Options\Option;
use InvalidArgumentException;
use Override;
use PhpParser\BuilderHelpers;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use PhpParser\Node\UseItem;
use ReflectionClass;
use ReflectionMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use UnitEnum;

/**
 * Moves every caller of a retired command onto its replacement through the list's argument templates, and lists the
 * rest on stderr. A --list line reads `Old\Command | New\Command | {name}, Switch::On | Extra\Import`, where {name} or
 * {n} is an old argument, {name}->id reads its property, and any other argument is a literal or a Class::CONSTANT.
 */
final class CommandMerger extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  array<string, array{replacement: string, template: list<string>, imports: list<string>}>  $merges
     */
    public function __construct(private readonly array $merges) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $merges = [];

        foreach ($arguments as $line) {
            $fields = array_map(trim(...), explode('|', $line));
            $template = Option::fromArraysValue($fields, 2);
            $replacement = $fields[1] ?? throw new InvalidArgumentException("Line has no replacement: {$line}");

            $merges[ltrim($fields[0], '\\')] = [
                'replacement' => ltrim($replacement, '\\'),
                'template' => $template->isEmpty() ? [] : array_map(trim(...), explode(',', $template->get())),
                'imports' => Option::fromArraysValue($fields, 3)->map(self::importsIn(...))->getOrElse([]),
            ];
        }

        if ($merges === []) {
            throw new InvalidArgumentException('Name the merges with --list=<file>.');
        }

        return new self($merges);
    }

    /**
     * The classes a line's imports field names, separated by commas.
     *
     * @param  string  $field
     * @return list<string>
     */
    private static function importsIn(string $field): array
    {
        $imports = array_map(trim(...), explode(',', $field));

        return array_values(array_filter($imports));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->moveCallers(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function moveCallers(CodebaseTree $tree): void
    {
        $words = array_map(ClassNameText::shortName(...), array_keys($this->merges));

        foreach ($tree->files($words) as $file) {
            $this->moveCallersIn($file);
        }
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private function moveCallersIn(TreeFile $file): void
    {
        if ($this->isRetiredCommandFile($file)) {
            self::note($file, 'belongs to a retired command: remove it');

            return;
        }

        $moved = [];
        $usedMerges = [];

        $retiredNames = array_filter($file->nodesOf(Name::class), $this->isRetiredName(...));

        foreach ($retiredNames as $name) {
            $retired = CodebaseTree::resolvedNameOf($name);
            $merge = $this->merges[$retired];
            $use = self::useOf($name);
            $isMoved = in_array($use, $moved, true);

            if (! $isMoved && ! $this->moveUse($use, $merge)) {
                self::note($file, "uses {$retired} on line {$name->getStartLine()}");

                continue;
            }

            $moved[] = $use;

            $usedMerges[$retired] = $merge;
        }

        foreach ($usedMerges as $retired => $merge) {
            $this->finishMerge($file, $retired, $merge);
        }
    }

    /**
     * Imports what the moved calls name, and writes the replacement's name in the file's doc comments.
     *
     * @param  TreeFile  $file
     * @param  string  $retired
     * @param  array{replacement: string, template: list<string>, imports: list<string>}  $merge
     */
    private function finishMerge(TreeFile $file, string $retired, array $merge): void
    {
        $file->markChanged();

        $file->import($merge['replacement']);

        foreach ($merge['imports'] as $import) {
            $file->import($import);
        }

        if ($retired !== $merge['replacement']) {
            self::renameInComments($file, $retired, $merge['replacement']);
        }
    }

    /**
     * Whether the file is one of a retired command's own: it shares the command's namespace.
     */
    private function isRetiredCommandFile(TreeFile $file): bool
    {
        $fileNamespace = $file->namespaceNode()?->name?->toString();

        foreach ($this->merges as $retired => $merge) {
            if ($retired !== $merge['replacement'] && ClassNameText::namespaceOf($retired) === $fileNamespace) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Name  $name
     * @return bool
     */
    private function isRetiredName(Name $name): bool
    {
        return ! $name->getAttribute('parent') instanceof UseItem && isset($this->merges[CodebaseTree::resolvedNameOf($name)]);
    }

    /**
     * The node a use of the name changes as a whole: a union type, the name itself where it is a type, or its parent.
     */
    private static function useOf(Name $name): Node
    {
        $parent = $name->getAttribute('parent');

        $isType = $parent instanceof ClassMethod
            || $parent instanceof Param
            || $parent instanceof Property
            || $parent instanceof NullableType;

        if ($parent instanceof UnionType || ! $isType) {
            return $parent;
        }

        return $name;
    }

    /**
     * Moves one use of a retired command onto its replacement; false for a use this tool cannot move.
     *
     * @param  Node  $use
     * @param  array{replacement: string, template: list<string>, imports: list<string>}  $merge
     * @return bool
     */
    private function moveUse(Node $use, array $merge): bool
    {
        $short = ClassNameText::shortName($merge['replacement']);

        if ($use instanceof UnionType) {
            $this->moveUnion($use);

            return true;
        }

        if ($use instanceof Name) {
            self::replace($use, new Name($short));

            return true;
        }

        $isClassName = $use instanceof Expr\ClassConstFetch && $use->name instanceof Identifier
            && $use->name->toString() === 'class';

        if ($isClassName) {
            $use->class = new Name($short);

            return true;
        }

        if (! $use instanceof Expr\New_ || ! self::hasPlainArguments($use)) {
            return false;
        }

        $arguments = $this->argumentsFrom($use, $merge['template']);

        if ($arguments === null) {
            return false;
        }

        self::replace($use, new Expr\New_(new Name($short), $arguments));

        return true;
    }

    /**
     * Writes each retired command of the union as its replacement, each type once.
     */
    private function moveUnion(UnionType $union): void
    {
        $types = [];

        foreach ($union->types as $type) {
            $short = $type instanceof Name ? $this->replacementShortNameOf($type) : null;

            $key = $short ?? 'node'.spl_object_id($type);

            $types[$key] ??= $short === null ? $type : new Name($short);
        }

        $kept = array_values($types);

        if (count($kept) === 1) {
            self::replace($union, $kept[0]);

            return;
        }

        $union->types = $kept;
    }

    /**
     * The short name of the command that replaces the type when it names a retired one; null for any other type.
     */
    private function replacementShortNameOf(Name $type): string|null
    {
        $retired = CodebaseTree::resolvedNameOf($type);

        if (isset($this->merges[$retired])) {
            return ClassNameText::shortName($this->merges[$retired]['replacement']);
        }

        return null;
    }

    /**
     * Puts the new node where the old one stood in its parent.
     */
    private static function replace(Node $old, Node $new): void
    {
        $parent = $old->getAttribute('parent');

        foreach ($parent->getSubNodeNames() as $property) {
            $value = $parent->{$property};
            $index = is_array($value) ? array_search($old, $value, true) : false;

            if ($value === $old) {
                $parent->{$property} = $new;
            } elseif ($index !== false) {
                $value[$index] = $new;

                $parent->{$property} = $value;
            } else {
                continue;
            }

            $new->setAttribute('parent', $parent);

            return;
        }
    }

    /**
     * Writes the replacement's short name for the retired one in the file's doc comments.
     */
    private static function renameInComments(TreeFile $file, string $retired, string $replacement): void
    {
        $pattern = '/\\b'.preg_quote(ClassNameText::shortName($retired), '/').'\\b/';
        $short = ClassNameText::shortName($replacement);

        foreach ($file->find(static fn (Node $node) => $node->getDocComment() !== null) as $node) {
            $before = (string) $node->getDocComment()?->getText();
            $after = (string) preg_replace($pattern, $short, $before);

            if ($after !== $before) {
                $node->setDocComment(new Doc($after));
            }
        }
    }

    // ----------[ Arguments ]----------

    /**
     * The replacement's arguments from the template, or none when a placeholder names no argument of the call.
     *
     * @param  Expr\New_  $call
     * @param  list<string>  $template
     * @return list<Arg>|null
     */
    private function argumentsFrom(Expr\New_ $call, array $template): array|null
    {
        $values = $this->argumentValues($call);
        $arguments = [];

        foreach ($template as $item) {
            $value = self::templateValue($item, $values);

            if ($value === null) {
                return null;
            }

            $arguments[] = new Arg($value);
        }

        return $arguments;
    }

    /**
     * One template argument as a node: a placeholder with the properties read from it, or a constant.
     *
     * @param  string  $item
     * @param  array<string, Expr>  $values
     * @return Expr|null
     */
    private static function templateValue(string $item, array $values): Expr|null
    {
        if (preg_match('/^\{(\w+)\}((?:->\w+)*)$/', $item, $found) === 1) {
            $value = $values[$found[1]] ?? null;

            foreach (array_filter(explode('->', $found[2])) as $property) {
                $value = $value === null ? null : new Expr\PropertyFetch($value, $property);
            }

            return $value;
        }

        return match (true) {
            in_array($item, ['null', 'true', 'false'], true) => new Expr\ConstFetch(new Name($item)),
            preg_match('/^-?\d+$/', $item) === 1 => new Node\Scalar\Int_((int) $item),
            preg_match("/^'([^']*)'$/", $item, $string) === 1 => new Node\Scalar\String_($string[1]),
            preg_match('/^(\\\\?[A-Za-z_][\w\\\\]*)::(\w+)$/', $item, $constant) === 1 => new Expr\ClassConstFetch(
                self::nameOf($constant[1]),
                $constant[2],
            ),
            default => throw new InvalidArgumentException("Template argument {$item} is not a constant."),
        };
    }

    /**
     * @param  string  $class
     * @return Name
     */
    private static function nameOf(string $class): Name
    {
        if (str_starts_with($class, '\\')) {
            return new Name\FullyQualified(substr($class, 1));
        }

        return new Name($class);
    }

    /**
     * The call's arguments by placeholder: {n} is its n-th argument, {name} the argument the old command's
     * constructor names so, given by place or by name; an optional parameter left out holds its default.
     *
     * @param  Expr\New_  $call
     * @return array<string, Expr>
     */
    private function argumentValues(Expr\New_ $call): array
    {
        $constructor = $call->class instanceof Name ? self::constructorOf(CodebaseTree::resolvedNameOf($call->class)) : null;
        $parameters = $constructor?->getParameters() ?? [];
        $values = [];

        foreach ($parameters as $parameter) {
            if ($parameter->isDefaultValueAvailable()) {
                $values[$parameter->getName()] = self::nodeOfDefault($parameter->getDefaultValue());
            }
        }

        foreach ($call->getArgs() as $index => $argument) {
            $name = $argument->name?->toString() ?? ($parameters[$index] ?? null)?->getName() ?? (string) $index;

            $values[(string) $index] = $argument->value;
            $values[$name] = $argument->value;
        }

        return $values;
    }

    /**
     * @param  string  $class
     * @return ReflectionMethod|null
     */
    private static function constructorOf(string $class): ReflectionMethod|null
    {
        if (class_exists($class)) {
            return new ReflectionClass($class)->getConstructor();
        }

        return null;
    }

    /**
     * @param  mixed  $default
     * @return Expr
     */
    private static function nodeOfDefault(mixed $default): Expr
    {
        if ($default instanceof UnitEnum) {
            return new Expr\ClassConstFetch(new Name\FullyQualified($default::class), $default->name);
        }

        return BuilderHelpers::normalizeValue($default);
    }

    /**
     * @param  Expr\New_  $call
     * @return bool
     */
    private static function hasPlainArguments(Expr\New_ $call): bool
    {
        return ! array_any($call->args, static fn (Node $argument) => ! $argument instanceof Arg || $argument->unpack);
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $message
     * @return void
     */
    private static function note(TreeFile $file, string $message): void
    {
        fwrite(STDERR, "by hand: {$file->path}: {$message}\n");
    }

    // ----------[ Tests ]----------

    /**
     * The merge on a caller of a retired command: a new of it becomes the replacement filled from the template and its
     * type follows, a call whose template names no argument stays, and nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The retired.
             */
            private const string RETIRED = 'Tests\Fixtures\RefactorTools\MergeCommands\Retired\CloseTicketCommand';

            /**
             * The replacement.
             */
            private const string REPLACEMENT = 'Tests\Fixtures\RefactorTools\MergeCommands\Replacement\ReviseTicketCommand';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a retired command is built as its replacement from the template and its type follows',
                        CommandMerger::fromArguments([self::RETIRED.' | '.self::REPLACEMENT.' | {ticketId}, true']),
                        [
                            'tests/Fixtures/RefactorTools/MergeCommands/Desk.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a call whose template names no argument of it stays as it is',
                        CommandMerger::fromArguments([self::RETIRED.' | '.self::REPLACEMENT.' | {missing}, true']),
                        [
                            'tests/Fixtures/RefactorTools/MergeCommands/Stuck.php',
                        ],
                    ),
                ];
            }

            public function test_a_list_with_no_lines_is_refused(): void
            {
                try {
                    CommandMerger::fromArguments([]);
                } catch (InvalidArgumentException $refusal) {
                    $this->assertInstanceOf(InvalidArgumentException::class, $refusal);

                    return;
                }

                $this->fail('No InvalidArgumentException was thrown.');
            }
        };
    }
}
