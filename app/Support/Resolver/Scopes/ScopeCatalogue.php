<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Exceptions\ScopeRefused;
use Illuminate\Database\Eloquent\Attributes\Scope as ScopeAttribute;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes a read may declare, checked against the subject resolver that reads: a scope given by its class name is
 * made without arguments, the subject implements the contract each scope names, and a status or type is one of the
 * subject's own.
 */
final class ScopeCatalogue
{
    /**
     * The scopes as objects, each checked against the resolver's model.
     *
     * @param  class-string  $subject  the resolver that reads with the scopes
     * @param  list<Scope | class-string<Scope>>  $scopes
     * @return list<Scope>
     *
     * @throws ScopeRefused
     */
    public static function checked(string $subject, array $scopes): array
    {
        $made = array_map(self::scopeOf(...), $scopes);

        foreach ($made as $scope) {
            self::assertSupports($subject, $scope);
        }

        return $made;
    }

    /**
     * @param  Scope | class-string<Scope>  $scope
     *
     * @throws ScopeRefused
     */
    private static function scopeOf(Scope|string $scope): Scope
    {
        if ($scope instanceof Scope) {
            return $scope;
        }

        if (self::takesArguments($scope)) {
            throw ScopeRefused::needsArguments($scope);
        }

        return new $scope();
    }

    /**
     * @param  class-string<Scope>  $scope
     */
    private static function takesArguments(string $scope): bool
    {
        $constructor = Reflector::of($scope)->constructor();

        return $constructor->isDefined() && $constructor->get()->requiredParameterCount() > 0;
    }

    /**
     * The scope fits the resolver when the resolver's model declares the scope's predicate as an Eloquent scope.
     *
     * @param  class-string  $resolver
     *
     * @throws ScopeRefused
     */
    private static function assertSupports(string $resolver, Scope $scope): void
    {
        $predicate = $scope->predicate();

        if ($predicate === '') {
            return;
        }

        /**
         * @var class-string<Model> $model a resolver of the catalogue reads one model
         */
        $model = $resolver::modelClass();

        if (! self::declaresScope($model, $predicate)) {
            throw ScopeRefused::unsupported($model, $scope::class, $predicate);
        }
    }

    /**
     * Whether the model declares the predicate as an Eloquent scope: a method marked #[Scope], or one named scope<Name>.
     *
     * @param  class-string<Model>  $model
     */
    private static function declaresScope(string $model, string $predicate): bool
    {
        $declaration = Reflector::of($model);
        $prefixedName = 'scope'.ucfirst($predicate);

        if ($declaration->hasMethod($prefixedName)) {
            return true;
        }

        return $declaration->hasMethod($predicate)
            && $declaration->method($predicate)->attributes(ScopeAttribute::class)->first()->isDefined();
    }
}
