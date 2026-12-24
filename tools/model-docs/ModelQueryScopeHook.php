<?php

declare(strict_types=1);

namespace Tools\ModelDocs;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
    private const array QUERY_STARTS = ['query', 'newQuery', 'newModelQuery'];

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
     * @param  ReflectedMethod  $method
     * @return list<string>
     */
    private static function argumentsOf(ReflectedMethod $method): array
    {
        $comment = $method->documentationComment();
        $parameters = array_slice($method->parameters(), 1);
        $imports = self::importsOf($method);
        $arguments = [];

        foreach ($parameters as $parameter) {
            $name = ($parameter->isVariadic() ? '...$' : '$').$parameter->name();

            $arguments[] = self::typeOf($parameter, $imports, $comment)." {$name}";
        }

        return $arguments;
    }

    /**
     * The classes the file of the scope imports, each in full by its short name: a scope of a trait stands in another file than the
     * model, which may not import them.
     *
     * @param  ReflectedMethod  $method
     * @return array<string, string>
     */
    private static function importsOf(ReflectedMethod $method): array
    {
        $code = $method->fileName()->map(file_get_contents(...));
        $imports = [];

        foreach ($code as $text) {
            preg_match_all('/^use ([\w\\\\]+\\\\(\w+));$/m', (string) $text, $found);

            $imports = array_combine($found[2], array_map(static fn (string $class): string => '\\'.$class, $found[1]));
        }

        return $imports;
    }

    /**
     * The parameter's type as its @param line writes it, with its classes in full, or else as declared.
     *
     * @param  ReflectedParameter  $parameter
     * @param  array<string, string>  $imports
     * @param  Option<string>  $comment  the scope's doc comment; none for a scope without one
     * @return string
     */
    private static function typeOf(ReflectedParameter $parameter, array $imports, Option $comment = new None()): string
    {
        // A type may hold spaces, such as array<int, string>, and a parameter that takes several has dots before its name.
        $pattern = '/@param\s+(\S.*?)\s+(?:\.{3})?\$'.preg_quote($parameter->name(), '/').'\b/';

        foreach ($comment as $text) {
            if (preg_match($pattern, $text, $match) === 1) {
                return (string) preg_replace_callback(
                    '/(?<![\\\\\w])[A-Z]\w*/',
                    static fn (array $name): string => $imports[$name[0]] ?? $name[0],
                    $match[1],
                );
            }
        }

        $names = $parameter->type()->map(self::namesOf(...))->getOrElse([]);

        return implode('|', $names);
    }

    /**
     * The declared type's names, each class written in full.
     *
     * @param  DeclaredType  $type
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
