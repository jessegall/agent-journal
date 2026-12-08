<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Scopes\ScopeTargetValidator;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * The scopes a class declares for the resolvers it is built with: each model's scopes on the class, replaced for one
 * parameter by the scopes that parameter declares, and the lock a parameter is marked with.
 */
final readonly class ClassScopeDeclaration
{
    /**
     * @param  list<Scoped>  $declarations  each naming its model
     */
    /**
     * @param  class-string|''  $input  the class the handler is handed, which generated scopes read
     */
    public function __construct(private array $declarations, private string $input = '') {}

    /**
     * The scopes that hold for a class: its own, those of each class it extends and those of each interface it
     * implements, so a scope on a base class or an interface holds for every class under it.
     *
     * @param  Reflector<object>  $class
     */
    public static function of(Reflector $class): self
    {
        $declarations = [];

        foreach (self::typesOf($class) as $type) {
            array_push($declarations, ...$type->attributes(Scoped::class));
        }

        return new self($declarations, self::inputOf($class));
    }

    /**
     * What the reader of the parameter carries: its scopes, checked against the target, and its lock.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     */
    public function optionsFor(ReflectedParameter $parameter, string $target, ResolverContext $context): ModelResolverConfiguration
    {
        $locked = $parameter->attributes(Lock::class)->first();
        $options = $locked->map(self::lockedAs(...))->getOrElse(ModelResolverConfiguration::unlocked());
        $declared = $this->scopesFor($parameter, $target);
        $scopes = new ScopeTargetValidator($target)->validate($declared);

        return $options->withScopes($scopes, $context);
    }

    /**
     * The parameter's own scopes when it declares them, else every scope the class declares for the target's model,
     * and with them the id its #[Bind] names. A parameter without a bind is bound to no id.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope | class-string<Scope>>
     */
    public function scopesFor(ReflectedParameter $parameter, string $target): array
    {
        $bound = $parameter->attributes(Bind::class)->first();
        $scopes = $this->declaredScopesFor($parameter, $target);

        if ($bound->isEmpty()) {
            return $scopes;
        }

        $scope = self::readsMany($parameter)
            ? $bound->get()->listScopeFor($parameter->name())
            : $bound->get()->scopeFor($parameter->name());

        return [
            ...$scopes,
            $scope,
        ];
    }

    /**
     * Whether the parameter reads every matching record, so its bind names a list of ids.
     */
    private static function readsMany(ReflectedParameter $parameter): bool
    {
        return $parameter->attributesImplementing(Resolve::class)->first()
            ->filter(self::isCollection(...))
            ->isDefined();
    }

    private static function isCollection(Resolve $resolve): bool
    {
        return $resolve->delegate === Resolve::COLLECTION;
    }

    /**
     * The scope that loads the relationships the parameter's #[Load] names, none without one.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope>
     */
    private static function loadScopesFor(ReflectedParameter $parameter, string $target): array
    {
        $loaded = $parameter->attributes(Load::class)->first();

        return $loaded->map(static fn (Load $load) => [$load->scopeFor($target::modelClass())])->getOrElse([]);
    }

    /**
     * The parameter's own scopes when it declares them, else those the class declares for the target's model, and
     * with them the scope that loads what its #[Load] names.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope | class-string<Scope>>
     */
    private function declaredScopesFor(ReflectedParameter $parameter, string $target): array
    {
        $loading = self::loadScopesFor($parameter, $target);

        foreach ($parameter->attributes(Scoped::class)->first() as $scoped) {
            return [
                ...$scoped->scopesOf($target::modelClass(), $this->input),
                ...$loading,
            ];
        }

        return [
            ...$this->classScopesFor($target),
            ...$loading,
        ];
    }

    /**
     * Every scope the class declares for the target's model.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope | class-string<Scope>>
     */
    private function classScopesFor(string $target): array
    {
        $scopes = [];

        foreach ($this->declarations as $declaration) {
            if ($declaration->appliesTo($target::modelClass())) {
                array_push($scopes, ...$declaration->scopesOf($target::modelClass(), $this->input));
            }
        }

        return $scopes;
    }

    /**
     * The class the handler's handle() is handed; empty for a class without one.
     *
     * @param  Reflector<object>  $class
     * @return class-string|''
     */
    private static function inputOf(Reflector $class): string
    {
        if (! $class->hasMethod('handle')) {
            return '';
        }

        $first = Option::fromValue($class->method('handle')->parameters()[0] ?? null);
        $type = $first->flatMap(self::typeOf(...))->map(self::classNameOf(...))->getOrElse('');

        if (Reflector::exists($type)) {
            return $type;
        }

        return '';
    }

    /**
     * @return Option<DeclaredType>
     */
    private static function typeOf(ReflectedParameter $parameter): Option
    {
        return $parameter->type();
    }

    private static function classNameOf(DeclaredType $type): string
    {
        return $type->className();
    }

    private static function lockedAs(Lock $locked): ModelResolverConfiguration
    {
        return ModelResolverConfiguration::lockedAs($locked->mode);
    }

    /**
     * The class, its parents and its interfaces, each of which may declare scopes.
     *
     * @param  Reflector<object>  $class
     * @return list<Reflector<object>>
     */
    private static function typesOf(Reflector $class): array
    {
        return [
            ...$class->lineage(),
            ...$class->interfaces(),
        ];
    }
}
