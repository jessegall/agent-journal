<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\ScopeMethodReader;

/**
 * Reads the columns a model names in its $attributes and casts(), and every place in the model that names one.
 *
 * @phpstan-type Site array{int, int, string}
 */
final readonly class ModelColumnReader
{
    /**
     * The columns the model gives a default or a cast.
     *
     * @param  ClassLike  $model
     * @return list<string>
     */
    public static function columnsOf(ClassLike $model): array
    {
        $names = array_map(static fn (String_ $key): string => $key->value, self::keysOf($model));

        return array_values(array_unique($names));
    }

    /**
     * Where the model names the column: its default, its cast, its scopes and its doc comments.
     *
     * @param  ClassLike  $model
     * @param  string  $old
     * @param  string  $new
     * @return list<Site>
     */
    public static function sitesOf(ClassLike $model, string $old, string $new): array
    {
        if (! in_array($old, self::columnsOf($model), true)) {
            return [];
        }

        $sites = [
            ...self::documentSites($model->getDocComment(), '/@property(?:-read|-write)?\s[^\n]*\$\K'.$old.'\b/', $new),
            ...self::documentSites($model->getMethod('casts')?->getDocComment(), '/@column\s+\K'.$old.'\b/', $new),
        ];

        foreach ([
            ...self::keysOf($model),
            ...self::scopeColumnsOf($model),
        ] as $text) {
            if ($text->value === $old) {
                $sites[] = [
                    $text->getStartFilePos(),
                    $text->getEndFilePos(),
                    $new,
                ];
            }
        }

        return $sites;
    }

    /**
     * The keys of the model's $attributes and of the array its casts() returns.
     *
     * @param  ClassLike  $model
     * @return list<String_>
     */
    private static function keysOf(ClassLike $model): array
    {
        $arrays = [];

        foreach ($model->getProperties() as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === 'attributes') {
                    $arrays[] = $item->default;
                }
            }
        }

        foreach (new NodeFinder()->findInstanceOf($model->getMethod('casts')->stmts ?? [], Return_::class) as $return) {
            $arrays[] = $return->expr;
        }

        $keys = [];

        foreach ($arrays as $array) {
            if ($array instanceof Array_) {
                array_push($keys, ...array_map(static fn (ArrayItem $item): Node|null => $item->key, $array->items));
            }
        }

        return array_values(array_filter($keys, static fn (Node|null $key = null): bool => $key instanceof String_));
    }

    /**
     * The columns the model's scopes name first in a call on their query.
     *
     * @param  ClassLike  $model
     * @return list<String_>
     */
    private static function scopeColumnsOf(ClassLike $model): array
    {
        $columns = [];

        foreach (array_filter($model->getMethods(), ScopeMethodReader::isMarkedScope(...)) as $scope) {
            foreach (new NodeFinder()->findInstanceOf($scope->stmts ?? [], MethodCall::class) as $call) {
                $first = $call->isFirstClassCallable() ? null : $call->getArgs()[0]->value ?? null;

                if ($first instanceof String_ && self::isCallOnQuery($call, $scope)) {
                    $columns[] = $first;
                }
            }
        }

        return $columns;
    }

    /**
     * Whether the chain of calls starts at the query the scope is given.
     */
    private static function isCallOnQuery(MethodCall $call, ClassMethod $scope): bool
    {
        $start = $call->var;

        while ($start instanceof MethodCall) {
            $start = $start->var;
        }

        $query = $scope->params[0]->var ?? null;

        return $start instanceof Variable && $query instanceof Variable && $start->name === $query->name;
    }

    /**
     * @param  Doc|null  $documentation
     * @param  string  $pattern
     * @param  string  $new
     * @return list<Site>
     */
    private static function documentSites(Doc|null $documentation, string $pattern, string $new): array
    {
        if ($documentation === null) {
            return [];
        }

        preg_match_all($pattern, $documentation->getText(), $matches, PREG_OFFSET_CAPTURE);

        return array_map(
            static fn (array $match): array => [
                $documentation->getStartFilePos() + $match[1],
                $documentation->getStartFilePos() + $match[1] + strlen($match[0]) - 1,
                $new,
            ],
            $matches[0],
        );
    }
}
