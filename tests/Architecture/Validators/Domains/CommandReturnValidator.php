<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Bus\Command;
use App\Engine\Domains\DomainModel;
use App\Engine\Options\Option;
use Generator;
use Override;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\HandledCommandReader;
use Tests\Architecture\Support\NameUse;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\CommandReturnWriter;

/**
 * A command that does not say what dispatching it gives back, or names other classes than its handler gives: every
 * command says @extends Command<T>, where T is what the bus hands back for its handler's result, a model as its
 * resource. The classes the command's doc comment names are compared with those of its handler's return type and doc,
 * each model taken as its resource. Each fact is "model <Model> <Resource>", "handler <Command> <classes>" or
 * "command <Command> <line> <declares> <classes>"; each finding is "<file>:<line>  <Command> ...".
 *
 * @extends CodeValidator<string>
 */
final readonly class CommandReturnValidator extends CodeValidator
{
    /**
     * The classes a type names that say how a value is held, not what it is.
     */
    private const array HOLDERS = [
        Command::class,
        Option::class,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'command-returns:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];
        $docNames = $file->docblockNames();

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...self::factsOf($class, $docNames));
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $resources = [];
        $handlers = [];

        foreach ($facts as $fileFacts) {
            foreach ($fileFacts as $fact) {
                $parts = explode("\t", $fact);

                if ($parts[0] === 'model') {
                    $resources[$parts[1]] = $parts[2];
                }

                if ($parts[0] === 'handler') {
                    $handlers[$parts[1]] = $parts[2] ?? null;
                }
            }
        }

        $findings = [];

        foreach ($facts as $path => $fileFacts) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($fileFacts as $fact) {
                $finding = self::findingOf(explode("\t", $fact), $handlers, $resources);

                if ($finding !== null) {
                    $findings[] = "{$relative}:{$finding}";
                }
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A command says what dispatching it gives back: @extends Command<T>, a model as its resource, as its handler '
            .'returns it. Write them all with php tools/refactor command-returns --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new CommandReturnWriter();
    }

    /**
     * The facts of one class: a model with its resource, a handler with the classes it returns, or a command with those
     * it declares.
     *
     * @param  Class_  $class
     * @param  list<NameUse>  $docNames
     * @return list<string>
     */
    private static function factsOf(Class_ $class, array $docNames): array
    {
        $name = $class->namespacedName?->toString();
        $command = HandledCommandReader::commandNameOf($class);
        $facts = [];

        if ($name === null || $class->isAbstract()) {
            return [];
        }

        if (ParsedFile::extendsType($name, DomainModel::class)) {
            $resource = $class->getMethod('asResource')?->returnType;

            if ($resource instanceof Name) {
                $facts[] = "model\t{$name}\t{$resource->toString()}";
            }
        }

        $isYielding = self::isYielding($class);

        if ($command !== null && ! $isYielding) {
            $facts[] = "handler\t{$command->toString()}\t".self::classesListOf(self::returnedClassesOf($class, $docNames));
        }

        if (ParsedFile::extendsType($name, Command::class) && $class->extends !== null) {
            $parent = $class->extends->toString();
            $named = self::namesIn($class, $docNames);
            $declares = in_array($parent, $named, true) ? 'declares' : 'silent';
            $declared = self::classesListOf(array_values(array_diff($named, [$parent])));

            $facts[] = "command\t{$name}\t{$class->getStartLine()}\t{$declares}\t{$declared}";
        }

        return $facts;
    }

    /**
     * Whether the handler's handle() is a Generator, whose doc names the yielded classes beside the returned one, so only
     * the command's template is checked to be there.
     */
    private static function isYielding(Class_ $handler): bool
    {
        $returned = $handler->getMethod('handle')?->returnType;

        return $returned instanceof Name && $returned->toString() === Generator::class;
    }

    /**
     * The classes a handler's handle() gives back: those of its return type and of its doc comment.
     *
     * @param  Class_  $handler
     * @param  list<NameUse>  $docNames
     * @return list<string>
     */
    private static function returnedClassesOf(Class_ $handler, array $docNames): array
    {
        $handle = $handler->getMethod('handle');

        if ($handle === null) {
            return [];
        }

        $native = [];

        foreach (NodeIndex::findInstanceOf($handle->returnType ?? [], Name::class) as $type) {
            $native[] = $type->toString();
        }

        return [
            ...$native,
            ...self::returnNamesIn($handle, $docNames),
        ];
    }

    /**
     * The classes the @return line of the node's doc comment names.
     *
     * @param  Node  $node
     * @param  list<NameUse>  $docNames
     * @return list<string>
     */
    private static function returnNamesIn(Node $node, array $docNames): array
    {
        $doc = $node->getDocComment();

        if ($doc === null) {
            return [];
        }

        $returnLines = [];

        foreach (explode("\n", $doc->getText()) as $offset => $text) {
            if (str_starts_with(ltrim($text, " *\t"), '@return')) {
                $returnLines[] = $doc->getStartLine() + $offset;
            }
        }

        $names = [];

        foreach ($docNames as $use) {
            if (in_array($use->line, $returnLines, true)) {
                $names[] = $use->name;
            }
        }

        return $names;
    }

    /**
     * The classes the node's doc comment names.
     *
     * @param  Node  $node
     * @param  list<NameUse>  $docNames
     * @return list<string>
     */
    private static function namesIn(Node $node, array $docNames): array
    {
        $doc = $node->getDocComment();

        if ($doc === null) {
            return [];
        }

        $names = [];

        foreach ($docNames as $use) {
            if ($use->line >= $doc->getStartLine() && $use->line <= $doc->getEndLine()) {
                $names[] = $use->name;
            }
        }

        return $names;
    }

    /**
     * The classes, those that only hold a value left out, sorted and joined.
     *
     * @param  list<string>  $classes
     * @return string
     */
    private static function classesListOf(array $classes): string
    {
        $named = array_values(array_unique(array_diff($classes, self::HOLDERS)));

        sort($named);

        return implode(',', $named);
    }

    /**
     * The fault of a command fact: no template, or other classes than its handler gives; none for any other fact.
     *
     * @param  list<string>  $parts
     * @param  array<string, string|null>  $handlers
     * @param  array<string, string>  $resources
     * @return string|null
     */
    private static function findingOf(array $parts, array $handlers, array $resources): string|null
    {
        if ($parts[0] !== 'command') {
            return null;
        }

        [, $command, $line, $declares] = $parts;
        $declared = $parts[4] ?? null;
        $short = substr($command, (int) strrpos($command, '\\') + 1);

        if ($declares === 'silent') {
            return "{$line}\t{$short} declares no return type";
        }

        if (! array_key_exists($command, $handlers)) {
            return null;
        }

        $given = self::receiptOf($handlers[$command], $resources);
        $isSame = ($declared ?? null) === $given;

        return $isSame ? null : "{$line}\t{$short} returns ".($declared ?? 'nothing').', its handler gives '.($given ?? 'nothing');
    }

    /**
     * The classes the bus hands back for a handler's classes: each model as its resource.
     *
     * @param  array<string, string>  $resources
     */
    private static function receiptOf(string|null $classes, array $resources): string|null
    {
        if ($classes === null) {
            return null;
        }

        $given = [];

        foreach (explode(',', $classes) as $class) {
            $given[] = $resources[$class] ?? $class;
        }

        sort($given);

        return implode(',', array_unique($given));
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a command without a template, and one that names the model where the bus gives its resource, are '
                            .'found; a void and a number are not',
                        [
                            'tests/Fixtures/CommandReturns',
                        ],
                        [
                            "tests/Fixtures/CommandReturns/CreateShelfCommand.php:12\tCreateShelfCommand declares no return type",
                            "tests/Fixtures/CommandReturns/FindShelfCommand.php:14\tFindShelfCommand returns "
                                .'Tests\Fixtures\CommandReturns\Shelf, its handler gives '
                                .'Tests\Fixtures\CommandReturns\ShelfResource',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
