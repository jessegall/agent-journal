<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Reflection\ReflectedParameter;
use App\Mcp\CommandTool;
use App\Mcp\JournalTool;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\ToolCommandWriter;

/**
 * A journal tool that writes outside the journal waits for another machine, so it runs no command, whose transaction
 * would stay open meanwhile. One that says it only reads runs none either, and a command tool uses the standard command
 * builder where it fits.
 * Each fault is "place<TAB>class".
 *
 * @extends CodeValidator<string>
 */
final readonly class ToolCommandValidator extends CodeValidator
{
    public const string METHOD = 'commandFor';

    /**
     * The base of a tool that runs no command.
     */
    private const string PLAIN_TOOL = 'Laravel\Mcp\Server\Tool';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tool-command:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::writesInCommand($class)) {
                $faults[] = "{$file->path}:{$class->getStartLine()}\t{$class->name}";
            }

            if (self::readsWithCommand($class)) {
                $faults[] = "{$file->path}:{$class->getStartLine()}\t{$class->name}";
            }

            $method = self::isCommandTool($class) ? $class->getMethod(self::METHOD) : null;

            if ($method !== null && self::isNeedless($method)) {
                $faults[] = "{$file->path}:{$method->getStartLine()}\t{$class->name}";
            }
        }

        return $faults;
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_merge([], ...array_values($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A journal tool marked Write waits for another machine: extend JournalTool, not CommandTool. '
            .'One marked Read changes nothing: move what it changes to a tool of its own. '
            .'Use php tools/refactor tool-commands --apply to remove a commandFor() that repeats the standard builder.';
    }

    /**
     * Whether a concrete journal tool declares a write outside the journal and runs a command for it.
     */
    private static function writesInCommand(Class_ $class): bool
    {
        if ($class->isAbstract() || $class->extends === null) {
            return false;
        }

        $parent = CodebaseTree::resolvedNameOf($class->extends);

        return self::isMarked($class, ToolType::Write) && ParsedFile::matchesType($parent, CommandTool::class);
    }

    /**
     * Whether a journal tool that declares it reads makes a command itself.
     */
    private static function readsWithCommand(Class_ $class): bool
    {
        return self::isMarked($class, ToolType::Read)
            && array_any(NodeIndex::findInstanceOf($class->stmts, New_::class), self::makesCommand(...));
    }

    private static function makesCommand(New_ $made): bool
    {
        return $made->class instanceof Name
            && ParsedFile::matchesType(CodebaseTree::resolvedNameOf($made->class), Command::class);
    }

    /**
     * Whether an attribute of the tool declares that it does this.
     */
    private static function isMarked(Class_ $class, ToolType $type): bool
    {
        return array_any(
            NodeIndex::findInstanceOf($class->attrGroups, Attribute::class),
            static fn (Attribute $attribute): bool => self::marks($attribute, $type),
        );
    }

    private static function marks(Attribute $attribute, ToolType $type): bool
    {
        $value = $attribute->args[0]->value ?? null;

        return CodebaseTree::resolvedNameOf($attribute->name) === ToolUse::class
            && $value instanceof ClassConstFetch
            && $value->class instanceof Name
            && CodebaseTree::resolvedNameOf($value->class) === ToolType::class
            && $value->name instanceof Identifier
            && $value->name->toString() === $type->name;
    }

    /**
     * Whether the class is a tool that runs a command, also through a base of its own.
     */
    public static function isCommandTool(Class_ $class): bool
    {
        $base = $class->extends === null ? '' : CodebaseTree::resolvedNameOf($class->extends);
        $isOfTool = str_ends_with($base, 'Tool') && $base !== self::PLAIN_TOOL;

        return $isOfTool && ! $class->isAbstract();
    }

    /**
     * The command the method ends with building; null for a method that ends another way.
     */
    public static function builtCommandOf(ClassMethod $method): New_|null
    {
        $statements = $method->stmts ?? [];
        $last = array_last($statements);
        $built = $last instanceof Return_ ? $last->expr : null;

        if ($built instanceof New_ && $built->class instanceof Name) {
            return $built;
        }

        return null;
    }

    /**
     * Whether the method only does what the base does: locals read from the request, then the command made of them.
     */
    public static function isNeedless(ClassMethod $method): bool
    {
        $built = self::builtCommandOf($method);
        $locals = self::localsOf($method);

        if ($built === null || $locals === null || count($method->getParams()) !== 1) {
            return false;
        }

        $command = $built->class instanceof Name ? CodebaseTree::resolvedNameOf($built->class) : '';
        $names = self::parameterNamesOf($command);

        foreach ($built->getArgs() as $position => $argument) {
            $isLocal = $argument->value instanceof Variable && is_string($argument->value->name);
            $value = $isLocal ? ($locals[$argument->value->name] ?? null) : $argument->value;
            $name = $names[$position] ?? '';

            if ($value === null || ! self::isFilledByName($value, $name)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The value of each local by its name; null when a statement before the return does anything else.
     *
     * @param  ClassMethod  $method
     * @return array<string, Expr>|null
     */
    private static function localsOf(ClassMethod $method): array|null
    {
        $locals = [];

        foreach (array_slice($method->stmts ?? [], 0, -1) as $statement) {
            $assign = $statement instanceof Expression ? $statement->expr : null;

            if (! $assign instanceof Assign || ! $assign->var instanceof Variable || ! is_string($assign->var->name)) {
                return null;
            }

            $locals[$assign->var->name] = $assign->expr;
        }

        return $locals;
    }

    /**
     * Whether the base fills the parameter with the same value: a Data of the request, nothing, or the argument of its
     * name.
     */
    private static function isFilledByName(Expr $value, string $parameter): bool
    {
        if ($value instanceof StaticCall && $value->name instanceof Identifier) {
            $given = $value->getArgs()[0]->value ?? null;
            $isFromRequest = $value->name->toString() === 'from' && $given instanceof Variable && $given->name === 'request';
            $isNone = $value->class instanceof Name && $value->class->getLast() === 'None';

            return $isFromRequest || $isNone;
        }

        return self::argumentReadBy($value) === CommandBuilder::argumentOf($parameter);
    }

    /**
     * The argument a read of the request gives as it came, as a text or a list; blank for any other value.
     */
    private static function argumentReadBy(Expr $value): string
    {
        $isList = $value instanceof FuncCall && $value->name instanceof Name && $value->name->toString() === 'array_values';
        $isText = $value instanceof MethodCall && $value->name instanceof Identifier && $value->name->toString() === 'toString';
        $read = $isList ? ($value->getArgs()[0]->value ?? null) : ($isText ? $value->var : $value);
        $isRead = $read instanceof MethodCall && $read->var instanceof Variable && $read->var->name === 'request';
        $argument = $isRead ? ($read->getArgs()[0]->value ?? null) : null;

        if ($argument instanceof String_) {
            return $argument->value;
        }

        return '';
    }

    /**
     * The names of the command's constructor parameters, in their order.
     *
     * @param  string  $command
     * @return list<string>
     */
    private static function parameterNamesOf(string $command): array
    {
        if (! ParsedFile::isLoadable($command)) {
            return [];
        }

        foreach (ParsedFile::reflectionOf($command)->constructor() as $constructor) {
            return array_map(
                static fn (ReflectedParameter $parameter): string => $parameter->name(),
                $constructor->parameters(),
            );
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ToolCommandWriter();
    }

    // ----------[ Tests ]----------

    /**
     * A write outside CommandTool, a command in a tool that only reads, and a commandFor() that repeats the base are
     * found.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FOLDER = 'tests/Fixtures/ToolCommands';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a commandFor that repeats the base is found, one that does more is not',
                        [self::FOLDER.'/ChangeTaskTool.php', self::FOLDER.'/CloseTaskTool.php'],
                        [self::FOLDER."/ChangeTaskTool.php:20\tChangeTaskTool"],
                        leftAfterTool: [],
                    ),
                    new FixtureCase(
                        'a tool marked Write runs no command',
                        [self::FOLDER.'/SendNoteTool.php', self::FOLDER.'/WriteNoteTool.php'],
                        [self::FOLDER."/SendNoteTool.php:12\tSendNoteTool"],
                    ),
                    new FixtureCase(
                        'a tool marked Read makes no command',
                        [self::FOLDER.'/ListNotesTool.php', self::FOLDER.'/FollowNoteTool.php'],
                        [self::FOLDER."/FollowNoteTool.php:13\tFollowNoteTool"],
                    ),
                ];
            }
        };
    }
}
