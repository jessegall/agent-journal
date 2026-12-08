<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\InputProxy;
use Attribute;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes a class's resolvers read inside. On the class it names what is scoped (a model, a list of models or an
 * interface) and then the scopes; on one parameter it names only the scopes that replace the class's, or none.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Scoped
{
    /**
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
    private array $named;

    /**
     * The path a name reads instead of itself, given as named arguments: actor: 'request.owner'.
     *
     * @var array<string, string>
     */
    private array $paths;

    /**
     * @param  class-string | list<class-string> | list<Scope | class-string<Scope>> | Closure  $modelsOrScopes  what is
     *                                                                                                           scoped when scopes follow, else the scopes, or a generated scope
     * @param  Scope | class-string<Scope> | list<Scope | class-string<Scope>> | Closure  $scopes
     * @param  Closure | string  ...$more  further generated scopes, and by name the path a name reads instead
     */
    public function __construct(
        string|array|Closure $modelsOrScopes = [],
        Scope|string|array|Closure $scopes = [],
        Closure|string ...$more,
    ) {
        $this->named = array_values(array_filter([
            $modelsOrScopes,
            $scopes,
            ...array_values($more),
        ], self::isClosure(...)));

        $this->paths = array_filter($more, is_string(...));

        if ($modelsOrScopes instanceof Closure) {
            $this->models = array_map(self::modelOf(...), $this->named);
            $this->scopes = [];

            return;
        }

        $given = is_array($scopes) ? $scopes : [$scopes];

        if ($this->hasEmptyScopes($modelsOrScopes, $given)) {
            /** @var list<Scope | class-string<Scope>> $modelsOrScopes */
            $this->models = [];
            $this->scopes = $modelsOrScopes;

            return;
        }

        /** @var class-string | list<class-string> $modelsOrScopes */
        $this->models = is_array($modelsOrScopes) ? $modelsOrScopes : [$modelsOrScopes];
        $this->scopes = $given;
    }

    /**
     * The scopes for resolvers of the model: the declared ones, or the generated ones of that model built for the
     * class the handler is handed.
     *
     * @param  class-string<Model>  $model
     * @param  class-string|''  $input
     * @return list<Scope | class-string<Scope>>
     */
    public function scopesOf(string $model, string $input): array
    {
        if ($this->named === []) {
            return $this->scopes;
        }

        $proxy = new InputProxy($input, $this->paths);
        $scopes = [];

        foreach ($this->named as $build) {
            if (self::modelOf($build) === $model) {
                $scopes[] = $build($proxy);
            }
        }

        return $scopes;
    }

    private static function isClosure(mixed $value): bool
    {
        return $value instanceof Closure;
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

    /**
     * Whether the declaration scopes resolvers of the model: it names the model, or an interface or parent of it.
     *
     * @param  class-string<Model>  $model
     */
    public function appliesTo(string $model): bool
    {
        return array_any($this->models, static fn (string $named) => Reflector::matchesType($model, $named));
    }

    /**
     * @return list<Scope | class-string<Scope>>
     */
    public function scopes(): array
    {
        return $this->scopes;
    }

    /**
     * @param  string|list<Scope|class-string>  $modelsOrScopes
     * @param  array<array-key, mixed>  $given
     *
     * @phpstan-assert-if-true =array<array-key, mixed> $modelsOrScopes
     * @phpstan-assert-if-true =array{} $given
     */
    private function hasEmptyScopes(string|array $modelsOrScopes, array $given): bool
    {
        return is_array($modelsOrScopes) && $given === [];
    }
}
