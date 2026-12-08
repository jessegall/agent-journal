<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\ScopedArgumentList;
use Attribute;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes a class's resolvers read inside. Above a class it may first name what is scoped (a model, a list of
 * models or an interface); on a parameter it adds scopes to the class's, or with reset: true replaces them.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Scoped
{
    /**
     * Whether a parameter reads without the scopes its class declares.
     */
    private bool $resets;

    /**
     * The models named first, whose resolvers the declared scopes cover; none on a parameter.
     *
     * @var list<class-string>
     */
    private array $models;

    /**
     * @var list<Scope | class-string<Scope>>
     */
    private array $scopes;

    /**
     * The generated scopes of model resolvers, such as InboxResolver::ATTACHED_TO, each building its scope from an
     * input proxy.
     *
     * @var list<Closure(InputProxy<object>): Scope>
     */
    private array $generated;

    /**
     * By name what a value of a generated scope reads instead: a path (actor: 'request.owner'), a bind, or a value.
     *
     * @var array<string, mixed>
     */
    private array $paths;

    public function __construct(mixed ...$given)
    {
        $arguments = new ScopedArgumentList($given);

        $this->resets = $arguments->resets();
        $this->models = $arguments->models();
        $this->scopes = $arguments->scopes();
        $this->generated = $arguments->generatedScopes();
        $this->paths = $arguments->paths();
    }

    /**
     * The scopes for resolvers of the model: the declared ones when they cover the model, and the generated ones of
     * that model built for the class the handler is handed.
     *
     * @param  class-string<Model>  $model
     * @param  class-string|''  $input
     * @return list<Scope | class-string<Scope>>
     */
    public function scopesOf(string $model, string $input): array
    {
        $scopes = $this->coversDeclared($model) ? $this->scopes : [];
        $proxy = new InputProxy($input, $this->paths);

        foreach ($this->generated as $build) {
            $isOfModel = self::modelOf($build) === $model;

            if ($isOfModel) {
                $scopes[] = $build($proxy);
            }
        }

        return $scopes;
    }

    /**
     * Whether the declaration scopes resolvers of the model: it names the model, an interface or parent of it, or
     * holds a generated scope of it.
     *
     * @param  class-string<Model>  $model
     */
    public function appliesTo(string $model): bool
    {
        $generatedModels = array_map(self::modelOf(...), $this->generated);

        return Reflector::matchesAnyType($model, [...$this->models, ...$generatedModels]);
    }

    public function resets(): bool
    {
        return $this->resets;
    }

    /**
     * Whether the declared scopes cover resolvers of the model: no model is named, or one it matches.
     *
     * @param  class-string<Model>  $model
     */
    private function coversDeclared(string $model): bool
    {
        return $this->models === [] || Reflector::matchesAnyType($model, $this->models);
    }

    /**
     * The model of the resolver a generated scope belongs to.
     *
     * @return class-string<Model>
     */
    private static function modelOf(Closure $build): string
    {
        $resolver = Reflector::closureClass($build)->getOrThrow(ResolverInjectionRefused::notBound());

        return $resolver::modelClass();
    }
}
