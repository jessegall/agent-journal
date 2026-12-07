<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Scope;
use Attribute;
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
     * @param  class-string | list<class-string> | list<Scope | class-string<Scope>>  $modelsOrScopes  what is scoped
     *                                                                                                 when scopes follow, else the scopes
     * @param  Scope | class-string<Scope> | list<Scope | class-string<Scope>>  $scopes
     */
    public function __construct(string|array $modelsOrScopes = [], Scope|string|array $scopes = [])
    {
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
