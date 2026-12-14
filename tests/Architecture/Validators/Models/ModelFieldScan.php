<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each value built from a model handed in as a parameter: a field of it read into the value's arguments, as
 * Value|Model|field|path:line, or the model itself handed to Value::from(), as Value|Model|*|path:line. Which values
 * are no Resource of that model is asked of the running code afterwards.
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelFieldScan extends CodeValidator
{
    private const int LOCAL_READ_LIMIT = 3;

    private const string WHOLE_MODEL = '*';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-field-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $declared) {
            $className = $declared->namespacedName?->toString() ?? '';

            foreach (NodeIndex::findInstanceOf($declared->stmts, FunctionLike::class) as $function) {
                $models = self::modelParametersOf($function);

                if ($models === []) {
                    continue;
                }

                $body = $function->getStmts() ?? [self::bodyOf($function)];

                foreach (NodeIndex::find($body, self::isBuild(...)) as $build) {
                    /** @var New_|StaticCall $build */
                    $value = self::classOf($build, $className);

                    foreach (self::modelReadsIn($build, $models) as [$model, $field, $line]) {
                        $findings[] = "{$value}|{$model}|{$field}|{$path}:{$line}";
                    }
                }
            }
        }

        return array_values(array_unique($findings));
    }

    /**
     * The function's parameters typed by a class of a Models namespace, by variable name.
     *
     * @param  FunctionLike  $function
     * @return array<string, string>
     */
    private static function modelParametersOf(FunctionLike $function): array
    {
        $models = [];

        foreach ($function->getParams() as $parameter) {
            $type = $parameter->type;

            $name = self::nameOf($parameter);

            if ($type instanceof Name && str_contains($type->toString(), '\\Models\\') && $name !== null) {
                $models[$name] = $type->toString();
            }
        }

        return $models;
    }

    /**
     * @param  Param  $parameter
     * @return string|null
     */
    private static function nameOf(Param $parameter): string|null
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : null;
    }

    /**
     * @param  FunctionLike  $function
     * @return Node
     */
    private static function bodyOf(FunctionLike $function): Node
    {
        return $function instanceof Expr\ArrowFunction ? $function->expr : new Node\Stmt\Nop();
    }

    /**
     * Each read of a model parameter inside the build's arguments: $model->field, or the model handed whole.
     *
     * @param  New_|StaticCall  $build
     * @param  array<string, string>  $models
     * @return list<array{string, string, int}>
     */
    private static function modelReadsIn(New_|StaticCall $build, array $models): array
    {
        $reads = [];

        foreach ($build->getArgs() as $argument) {
            $value = $argument->value;
            $reaching = [$value];
            $previous = $build->getStartFilePos();

            for ($step = 0; $step <= self::LOCAL_READ_LIMIT && $reaching !== []; $step++) {
                $next = [];

                foreach ($reaching as $expression) {
                    $model = self::modelOf($expression, $models);

                    if ($model !== null) {
                        $reads[] = [
                            $model,
                            self::WHOLE_MODEL,
                            $argument->getStartLine(),
                        ];
                    }

                    foreach (NodeIndex::findInstanceOf([$expression], PropertyFetch::class) as $fetch) {
                        $model = self::modelOf($fetch->var, $models);

                        if ($model !== null && $fetch->name instanceof Identifier) {
                            $reads[] = [
                                $model,
                                $fetch->name->toString(),
                                $argument->getStartLine(),
                            ];
                        }
                    }

                    foreach (NodeIndex::findInstanceOf([$expression], Variable::class) as $variable) {
                        $assigned = self::assignedBefore($build, $variable, $previous);

                        if ($assigned instanceof Expr\Assign) {
                            $next[] = $assigned->expr;
                        }
                    }
                }

                $reaching = $next;

                $previous = $reaching === []
                    ? 0
                    : min(array_map(fn (Expr $expression) => $expression->getStartFilePos(), $reaching));
            }
        }

        return $reads;
    }

    /**
     * @param  Node  $build
     * @param  Variable  $variable
     * @param  int  $before
     * @return Expr\Assign|null
     */
    private static function assignedBefore(Node $build, Variable $variable, int $before): Expr\Assign|null
    {
        $scope = $build->getAttribute('parent');

        while ($scope instanceof Node && ! $scope instanceof FunctionLike) {
            $scope = $scope->getAttribute('parent');
        }

        if (! $scope instanceof FunctionLike || ! is_string($variable->name)) {
            return null;
        }

        $matched = null;

        foreach ($scope->getStmts() ?? [] as $statement) {
            if ($statement->getStartFilePos() >= $before) {
                break;
            }

            if ($statement instanceof Node\Stmt\Expression && $statement->expr instanceof Expr\Assign
                && $statement->expr->var instanceof Variable && $statement->expr->var->name === $variable->name) {
                $matched = $statement->expr;
            }
        }

        return $matched;
    }

    /**
     * The model class of a model parameter the value names; null for any other value.
     *
     * @param  Expr  $value
     * @param  array<string, string>  $models
     * @return string|null
     */
    private static function modelOf(Expr $value, array $models): string|null
    {
        return $value instanceof Variable && is_string($value->name) ? $models[$value->name] ?? null : null;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isBuild(Node $node): bool
    {
        if ($node instanceof New_) {
            return $node->class instanceof Name;
        }

        $isFrom = $node instanceof StaticCall && $node->name instanceof Identifier
            && $node->name->toString() === 'from';

        return $isFrom && $node->class instanceof Name && ! $node->isFirstClassCallable();
    }

    /**
     * The class built, self and static read as the class the call is written in.
     */
    private static function classOf(New_|StaticCall $build, string $className): string
    {
        $name = $build->class instanceof Name ? $build->class->toString() : '';

        return in_array($name, ['self', 'static'], true) ? $className : $name;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
