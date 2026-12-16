<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Illuminate\Http\Request;
use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends CodeValidator<string> */
final readonly class EmptyDefaultScan extends CodeValidator
{
    /**
     * The input functions.
     */
    private const array INPUT_FUNCTIONS = [
        'file_get_contents',
        'fgets',
        'getenv',
        'json_decode',
        'parse_ini_file',
    ];

    /**
     * The request reads.
     */
    private const array REQUEST_READS = [
        'input',
        'query',
        'route',
        'post',
        'cookie',
        'header',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'empty-defaults-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->code, '??')) {
            return [];
        }

        $choices = NodeIndex::findInstanceOf($file->statements, Expr\BinaryOp\Coalesce::class);
        $findings = [];

        foreach ($choices as $choice) {
            if (self::isEmptyDefault($choice->right) && ! self::readsExternalInput($choice->left)) {
                $findings[] = "{$file->path}:{$choice->getStartLine()} supplies an empty default for an internal value";
            }
        }

        return $findings;
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function isEmptyDefault(Expr $expression): bool
    {
        return match (true) {
            $expression instanceof Scalar\String_ => $expression->value === '',
            $expression instanceof Scalar\Int_ => $expression->value === 0,
            $expression instanceof Scalar\Float_ => $expression->value === 0.0,
            $expression instanceof Expr\Array_ => $expression->items === [],
            $expression instanceof Expr\ConstFetch => in_array($expression->name->toLowerString(), [
                'true',
                'false',
            ], true),
            $expression instanceof Expr\New_ => $expression->args === [],
            $expression instanceof Expr\StaticCall => self::isEmptyFactory($expression),
            default => false,
        };
    }

    /**
     * @param  Expr\StaticCall  $call
     * @return bool
     */
    private static function isEmptyFactory(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Name && $call->name instanceof Identifier
            && $call->args === [] && (in_array($call->name->toLowerString(), ['empty', 'none'], true)
                || (in_array($call->class->getLast(), [
                    'None',
                    'Optional',
                ], true) && $call->name->toString() === 'create'));
    }

    /**
     * @param  Expr  $expression
     * @param  int  $depth
     * @return bool
     */
    private static function readsExternalInput(Expr $expression, int $depth = 0): bool
    {
        if ($depth > 4) {
            return false;
        }

        return match (true) {
            $expression instanceof Expr\ArrayDimFetch => self::readsExternalInput($expression->var, $depth + 1),
            $expression instanceof Expr\Cast => self::readsExternalInput($expression->expr, $depth + 1),
            $expression instanceof Expr\FuncCall => $expression->name instanceof Name
                && in_array($expression->name->toLowerString(), self::INPUT_FUNCTIONS, true),
            $expression instanceof Expr\MethodCall => self::readsRequest($expression),
            $expression instanceof Expr\Variable => self::readsAssignedInput($expression, $depth),
            default => false,
        };
    }

    /**
     * @param  Expr\MethodCall  $call
     * @return bool
     */
    private static function readsRequest(Expr\MethodCall $call): bool
    {
        if (! $call->name instanceof Identifier || ! in_array($call->name->toString(), self::REQUEST_READS, true)) {
            return false;
        }

        $types = new DeclaredTypeReader(static fn () => null)->typesOf($call->var);

        if ($call->var instanceof Expr\Variable && $call->var->name === 'this') {
            $class = DeclaredTypeReader::enclosing($call, Class_::class);
            $types = $class instanceof Class_ && $class->extends !== null ? [$class->extends->toString()] : [];
        }

        return array_any($types, fn (string $type) => ParsedFile::matchesType($type, Request::class));
    }

    /**
     * @param  Expr\Variable  $variable
     * @param  int  $depth
     * @return bool
     */
    private static function readsAssignedInput(Expr\Variable $variable, int $depth): bool
    {
        $scope = DeclaredTypeReader::enclosing($variable, FunctionLike::class);

        if (! $scope instanceof FunctionLike || ! is_string($variable->name)) {
            return false;
        }

        $assignments = NodeIndex::findInstanceOf($scope->getStmts() ?? [], Expr\Assign::class);

        $matches = array_filter(
            $assignments,
            fn (Expr\Assign $assignment) => self::assignsBefore($assignment, $variable, $scope),
        );

        $matches = array_values($matches);

        return count($matches) === 1 && self::readsExternalInput($matches[0]->expr, $depth + 1);
    }

    /**
     * @param  Expr\Assign  $assignment
     * @param  Expr\Variable  $variable
     * @param  FunctionLike  $scope
     * @return bool
     */
    private static function assignsBefore(Expr\Assign $assignment, Expr\Variable $variable, FunctionLike $scope): bool
    {
        return $assignment->var instanceof Expr\Variable
            && $assignment->var->name === $variable->name
            && $assignment->getEndFilePos() < $variable->getStartFilePos()
            && DeclaredTypeReader::enclosing($assignment, FunctionLike::class) === $scope;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('the scan distinguishes internal values from request and json input', ['tests/Fixtures/Architecture/EmptyDefaults/ReadStep.php'], [
                        'tests/Fixtures/Architecture/EmptyDefaults/ReadStep.php:14 supplies an empty default for an internal value',
                        'tests/Fixtures/Architecture/EmptyDefaults/ReadStep.php:22 supplies an empty default for an internal value',
                        'tests/Fixtures/Architecture/EmptyDefaults/ReadStep.php:30 supplies an empty default for an internal value',
                        'tests/Fixtures/Architecture/EmptyDefaults/ReadStep.php:35 supplies an empty default for an internal value',
                    ]),
                ];
            }
        };
    }
}
