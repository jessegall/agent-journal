<?php

declare(strict_types=1);

namespace Tools\ModelDocs;

use App\Engine\Domains\ModelQuery;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Writes a model's scopes and query starters into its doc block as returning a ModelQuery of the model, with each
 * parameter typed as its own @param line types it.
 */
final class ModelQueryScopeHook implements ModelHookInterface
{
    /**
     * The model's static calls that start a query.
     */
    private const array QUERY_STARTS = [
        'query',
        'newQuery',
        'newModelQuery',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ModelsCommand $command, Model $model): void
    {
        $queryType = '\\'.ModelQuery::class.'<static>';

        foreach (self::QUERY_STARTS as $start) {
            $command->unsetMethod($start);

            $command->setMethod($start, $queryType);
        }

        foreach (Reflector::of($model)->methods() as $method) {
            if ($method->hasAttribute(Scope::class)) {
                $arguments = self::argumentsOf($method);

                $command->unsetMethod($method->name());

                $command->setMethod($method->name(), $queryType, $arguments);
            }
        }
    }

    /**
     * The scope's parameters after the query, each as its type and name.
     *
     * @return list<string>
     */
    private static function argumentsOf(ReflectedMethod $method): array
    {
        $comment = $method->documentationComment()->getOrElse('');
        $parameters = array_slice($method->parameters(), 1);
        $arguments = [];

        foreach ($parameters as $parameter) {
            $arguments[] = self::typeOf($parameter, $comment).' $'.$parameter->name();
        }

        return $arguments;
    }

    /**
     * The parameter's type as its @param line writes it, or else as declared.
     */
    private static function typeOf(ReflectedParameter $parameter, string $comment): string
    {
        $pattern = '/@param\s+(\S+)\s+\$'.preg_quote($parameter->name(), '/').'\b/';

        if (preg_match($pattern, $comment, $match) === 1) {
            return $match[1];
        }

        $names = $parameter->type()->map(self::namesOf(...))->getOrElse([]);

        return implode('|', $names);
    }

    /**
     * The declared type's names, each class written in full.
     *
     * @return list<string>
     */
    private static function namesOf(DeclaredType $type): array
    {
        $names = [];

        foreach ($type->names() as $name) {
            $names[] = Reflector::exists($name) ? '\\'.$name : $name;
        }

        return $names;
    }
}
