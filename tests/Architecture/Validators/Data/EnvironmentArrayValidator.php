<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\DocumentationComment;

/**
 * A container's environment kept as an array of names and values in place of an EnvironmentVariableBag: a parameter
 * or property named environment typed array, and $environment set to an array or written into one. Docker's own list
 * of NAME=value entries and the environments of processes (the tests, the tools and the engine's test doubles) are left
 * alone. Each fault is "line<TAB>what keeps the array".
 *
 * @extends CodeValidator<string>
 */
final readonly class EnvironmentArrayValidator extends CodeValidator
{
    /**
     * The name of a container's environment, as a parameter, a property and a local.
     */
    public const string ENVIRONMENT = 'environment';

    /**
     * The doc type of Docker's own environment entries, each NAME=value.
     */
    private const string ENTRY_LIST = 'list<string>';

    /**
     * The namespace of the engine's test doubles, whose environments are a process's.
     */
    private const array TESTING_NAMESPACE = [
        'App',
        'Engine',
        'Testing',
    ];

    /**
     * The namespace of the fixtures, each of which stands for project code under its own name.
     */
    private const array FIXTURE_NAMESPACE = [
        'Tests',
        'Fixtures',
    ];

    /**
     * The namespace parts of the tests and the tools, whose environments are a process's.
     */
    private const array PROCESS_PARTS = [
        'Tests',
        'Tools',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $namespace = NodeIndex::findInstanceOf($file->statements, Namespace_::class)[0] ?? null;
        $parts = $namespace?->name?->getParts() ?? [];

        if (self::holdsProcessEnvironments($parts)) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            array_push($faults, ...self::declarationFaultsOf($class));
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Assign::class) as $assign) {
            if (self::buildsArrayEnvironment($assign)) {
                $faults[] = "{$assign->getStartLine()}\t\$environment is built as an array";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A container\'s environment is an EnvironmentVariableBag, never an array of names and values: take and '
            .'pass the bag, build it with new EnvironmentVariableBag()->with(\'NAME\', $value), and read a variable with '
            .'valueOf(). Only Docker\'s own request turns it into entries. Rewrite them with php tools/refactor '
            .'environment-bags --apply.';
    }

    /**
     * Whether the parameter is named environment and typed array.
     */
    public static function isEnvironmentArray(Param $parameter): bool
    {
        return self::isEnvironmentVariable($parameter->var) && self::isArrayType($parameter->type);
    }

    /**
     * Whether the method's doc comment calls its environment a list, Docker's own NAME=value entries, which stay an
     * array.
     */
    public static function isEntryList(ClassMethod $method): bool
    {
        $comment = $method->getDocComment()?->getText();
        $types = $comment === null ? [] : DocumentationComment::parameterTypesOf($comment);

        return ($types[self::ENVIRONMENT] ?? null) === self::ENTRY_LIST;
    }

    /**
     * Whether a file of the namespace holds process environments, which stay arrays: one without a namespace, a test,
     * a tool or one of the engine's test doubles. A fixture is judged by the namespace after its own.
     *
     * @param  list<string>  $parts
     * @return bool
     */
    public static function holdsProcessEnvironments(array $parts): bool
    {
        $isFixture = array_slice($parts, 0, count(self::FIXTURE_NAMESPACE)) === self::FIXTURE_NAMESPACE;

        if ($isFixture) {
            $parts = array_slice($parts, count(self::FIXTURE_NAMESPACE) + 1);
        }

        $isTesting = array_slice($parts, 0, count(self::TESTING_NAMESPACE)) === self::TESTING_NAMESPACE;
        $isTestOrTool = array_intersect($parts, self::PROCESS_PARTS) !== [];

        return $parts === [] || $isTesting || $isTestOrTool;
    }

    /**
     * Whether the node is the variable $environment.
     */
    public static function isEnvironmentVariable(Node|null $node = null): bool
    {
        return $node instanceof Variable && $node->name === self::ENVIRONMENT;
    }

    /**
     * Whether the type is array.
     */
    public static function isArrayType(Node|null $type = null): bool
    {
        return $type instanceof Identifier && $type->toLowerString() === 'array';
    }

    /**
     * The parameters and properties of the class named environment and typed array, each as a fault.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function declarationFaultsOf(ClassLike $class): array
    {
        $faults = [];
        $className = $class->name?->toString() ?? '';

        foreach ($class->getMethods() as $method) {
            foreach ($method->params as $parameter) {
                if (self::isEnvironmentArray($parameter) && ! self::isEntryList($method)) {
                    $faults[] = "{$parameter->getStartLine()}\t{$className}::{$method->name} takes its environment as an array";
                }
            }
        }

        foreach ($class->getProperties() as $property) {
            $isEnvironment = $property->props[0]->name->toString() === self::ENVIRONMENT;

            if ($isEnvironment && self::isArrayType($property->type)) {
                $faults[] = "{$property->getStartLine()}\t{$className} keeps its environment as an array";
            }
        }

        return $faults;
    }

    /**
     * Whether the assignment sets $environment to an array or writes a variable into it.
     */
    private static function buildsArrayEnvironment(Assign $assign): bool
    {
        $target = $assign->var;
        $isSet = self::isEnvironmentVariable($target) && $assign->expr instanceof Array_;
        $isWritten = $target instanceof ArrayDimFetch && self::isEnvironmentVariable($target->var);

        return $isSet || $isWritten;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'an environment parameter or property typed array and $environment set to an array or written into are found; the bag, Docker\'s list of entries and a test\'s process environment are not',
                        [
                            'tests/Fixtures/EnvironmentArrays',
                        ],
                        [
                            "21\tBoatRunner::run takes its environment as an array",
                            "34\t\$environment is built as an array",
                            "38\t\$environment is built as an array",
                            "39\t\$environment is built as an array",
                            "15\tBoatStart keeps its environment as an array",
                        ],
                    ),
                ];
            }
        };
    }
}
