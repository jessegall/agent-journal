<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\ParserFactory;
use ReflectionMethod;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\FailureSkipper;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Adds a named argument to every new Class(...) that does not pass it yet, for a parameter a class just gained:
 * each argument is Class::parameter=expression, the expression written with fully qualified class names, such as
 * App\Tasks\Commands\SaveTask\SaveTaskCommand::projects=\App\Projects\Dto\ProjectSelection::all().
 */
final class CallArgumentAdder extends RefactorTool implements ArgumentReceiver, FailureSkipper
{

    // ----------[ Steps ]----------

    /**
     * @param  list<array{string, string, Expr}>  $arguments  each class, parameter and the value to pass
     */
    public function __construct(private readonly array $arguments) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $parser = new ParserFactory()->createForNewestSupportedVersion();
        $parsed = [];

        foreach ($arguments as $argument) {
            if (preg_match('/^\\\\?([\w\\\\]+)::(\w+)=(.+)$/', trim($argument), $match) !== 1) {
                continue;
            }

            $statements = $parser->parse("<?php {$match[3]};") ?? [];
            $value = $statements[0] instanceof Node\Stmt\Expression ? $statements[0]->expr : null;

            if (! $value instanceof Expr) {
                throw new RuntimeException("{$match[3]} is no expression");
            }

            $parsed[] = [
                $match[1],
                $match[2],
                $value,
            ];
        }

        return new self($parsed);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->addArguments(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function addArguments(CodebaseTree $tree): void
    {
        $short = array_map(static fn (array $argument): string => class_basename($argument[0]), $this->arguments);

        $this->eachFile($tree->files($short), $this->addToFile(...));
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private function addToFile(TreeFile $file): void
    {
        foreach ($file->nodesOf(Expr\New_::class) as $new) {
            if (! $new->class instanceof Node\Name) {
                continue;
            }

            $class = CodebaseTree::resolvedNameOf($new->class);

            foreach ($this->arguments as [$named, $parameter, $value]) {
                if ($class === $named && ! self::passes($new, $named, $parameter)) {
                    $new->args[] = new Node\Arg(clone $value, name: new Node\Identifier($parameter));

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Whether the call already passes the parameter: by name, by its place, or through unpacking.
     */
    private static function passes(Expr\New_ $new, string $class, string $parameter): bool
    {
        $positional = 0;

        foreach ($new->getArgs() as $argument) {
            if ($argument->name?->toString() === $parameter || $argument->unpack) {
                return true;
            }

            $positional += $argument->name === null ? 1 : 0;
        }

        return $positional > self::locationOf($class, $parameter);
    }

    /**
     * The place of the parameter in the class's constructor, counted from 0.
     */
    private static function locationOf(string $class, string $parameter): int
    {
        foreach (new ReflectionMethod($class, '__construct')->getParameters() as $declared) {
            if ($declared->getName() === $parameter) {
                return $declared->getPosition();
            }
        }

        throw new RuntimeException("{$class} has no parameter {$parameter}");
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a call without the argument gets it by name, and one that passes it is left',
                        CallArgumentAdder::fromArguments([
                            'Tests\\Fixtures\\RefactorTools\\AddCallArguments\\Shelf::label=\'oak\'',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/AddCallArguments/Library.php',
                        ],
                    ),
                ];
            }
        };
    }
}
