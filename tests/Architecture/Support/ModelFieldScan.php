<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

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
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * Each value built from a model handed in as a parameter: a field of it read into the value's arguments, as
 * Value|Model|field|path:line, or the model itself handed to Value::from(), as Value|Model|*|path:line. Which values
 * are no Resource of that model is asked of the running code afterwards.
 *
 * @implements FileScan<string>
 */
final readonly class ModelFieldScan implements FileScan
{
    private const string WHOLE_MODEL = '*';

    public function key(): string
    {
        return 'model-field-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);
        $findings = [];

        foreach ($finder->findInstanceOf($file->statements, ClassLike::class) as $declared) {
            $own = $declared->namespacedName?->toString() ?? '';

            foreach ($finder->findInstanceOf($declared->stmts, FunctionLike::class) as $function) {
                $models = self::modelParametersOf($function);

                if ($models === []) {
                    continue;
                }

                $body = $function->getStmts() ?? [self::bodyOf($function)];

                foreach ($finder->find($body, self::isBuild(...)) as $build) {
                    /** @var New_|StaticCall $build */
                    $value = self::classOf($build, $own);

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

    private static function nameOf(Param $parameter): ?string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : null;
    }

    private static function bodyOf(FunctionLike $function): Node
    {
        return $function instanceof Expr\ArrowFunction ? $function->expr : new Node\Stmt\Nop();
    }

    /**
     * Each read of a model parameter inside the build's arguments: $model->field, or the model handed whole.
     *
     * @param  array<string, string>  $models
     * @return list<array{string, string, int}>
     */
    private static function modelReadsIn(New_|StaticCall $build, array $models): array
    {
        $reads = [];
        $arguments = $build->getArgs();

        foreach ($arguments as $argument) {
            $model = self::modelOf($argument->value, $models);

            if ($build instanceof StaticCall && $model !== null) {
                $reads[] = [$model, self::WHOLE_MODEL, $argument->getStartLine()];
            }
        }

        foreach (new NodeFinder()->findInstanceOf($arguments, PropertyFetch::class) as $fetch) {
            $model = self::modelOf($fetch->var, $models);

            if ($model !== null && $fetch->name instanceof Identifier) {
                $reads[] = [$model, $fetch->name->toString(), $fetch->getStartLine()];
            }
        }

        return $reads;
    }

    /**
     * The model class of a model parameter the value names; null for any other value.
     *
     * @param  array<string, string>  $models
     */
    private static function modelOf(Expr $value, array $models): ?string
    {
        return $value instanceof Variable && is_string($value->name) ? $models[$value->name] ?? null : null;
    }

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
    private static function classOf(New_|StaticCall $build, string $own): string
    {
        $name = $build->class instanceof Name ? $build->class->toString() : '';

        return in_array($name, ['self', 'static'], true) ? $own : $name;
    }
}
