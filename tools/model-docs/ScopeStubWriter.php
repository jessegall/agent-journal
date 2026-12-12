<?php

declare(strict_types=1);

namespace Tools\ModelDocs;

use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Composer\ClassMapGenerator\ClassMapGenerator;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every model's query scopes as @method lines on Eloquent's builder, read from the models' own code, so the IDE finds
 * a scope on a relation or a query as it does on the model.
 */
final readonly class ScopeStubWriter
{
    /**
     * @param  array<string, string>  $scopes  each scope's @method line, by name
     */
    private function __construct(private array $scopes) {}

    /**
     * The scopes of every model in the folders.
     *
     * @param  list<string>  $folders
     * @return self
     */
    public static function of(array $folders): self
    {
        $scopes = [];

        foreach (self::modelsIn($folders) as $model) {
            foreach ($model->methods() as $method) {
                if ($method->hasAttribute(Scope::class)) {
                    $scopes[$method->name()] ??= self::methodLine($method);
                }
            }
        }

        ksort($scopes);

        return new self($scopes);
    }

    /**
     * The text of the stubs file.
     */
    public function file(): string
    {
        $lines = implode("\n", array_map(self::documentLine(...), $this->scopes));
        $builder = Reflector::of(Builder::class);

        return "<?php\n\n// Written by composer models:documents (tools/model-documents/scope-stubs.php) for the IDE only; never loaded.\n\n"
            ."namespace {$builder->namespaceName()} {\n    /**\n{$lines}\n     */\n"
            ."    class {$builder->shortName()} {}\n}\n";
    }

    /**
     * How many scopes the file lists.
     */
    public function scopeCount(): int
    {
        return count($this->scopes);
    }

    /**
     * The concrete models declared in the folders.
     *
     * @param  list<string>  $folders
     * @return list<Reflector<Model>>
     */
    private static function modelsIn(array $folders): array
    {
        $models = [];

        foreach ($folders as $folder) {
            foreach (array_keys(ClassMapGenerator::createMap($folder)) as $class) {
                $type = Reflector::of($class);

                if ($type->isSubclassOf(Model::class) && ! $type->isAbstract()) {
                    $models[] = $type;
                }
            }
        }

        return $models;
    }

    /**
     * The scope as a @method line, its parameters after the query.
     */
    private static function methodLine(ReflectedMethod $method): string
    {
        $parameters = array_slice($method->parameters(), 1);
        $written = implode(', ', array_map(self::parameter(...), $parameters));

        return "@method \$this {$method->name()}({$written})";
    }

    /**
     * The line as it stands in the document block.
     */
    private static function documentLine(string $line): string
    {
        return "     * {$line}";
    }

    /**
     * The parameter as a document block writes it.
     */
    private static function parameter(ReflectedParameter $parameter): string
    {
        $type = $parameter->type()->map(self::typeName(...))->getOrElse('');
        $variadic = $parameter->isVariadic() ? '...' : '';

        return trim("{$type} {$variadic}\${$parameter->name()}");
    }

    /**
     * The type as a document block writes it from any namespace: a class fully qualified, a union as mixed.
     */
    private static function typeName(DeclaredType $type): string
    {
        if (! $type->isNamed()) {
            return 'mixed';
        }

        if ($type->isBuiltin()) {
            return $type->name();
        }

        return '\\'.$type->className();
    }
}
