<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Scopes;

use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\Contracts\ScopeValidator;
use App\Deprecated\Support\Resolver\Exceptions\ScopeRefused;
use App\Deprecated\Support\Resolver\Scopes\Concerns\ValidatesScopes;
use Illuminate\Database\Eloquent\Attributes\Scope as ScopeAttribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Validates that each scope fits the target that reads with it: the target's model declares the predicate the scope
 * applies.
 *
 * @deprecated
 */
final readonly class ScopeTargetValidator implements ScopeValidator
{
    use ValidatesScopes;

    /**
     * @param  class-string  $target  the resolver that reads with the scopes
     */
    public function __construct(private string $target) {}

    /**
     * @throws ScopeRefused
     */
    protected function validateScope(Scope $scope): void
    {
        self::assertSupports($this->target, $scope);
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

        if (! self::hasPredicate($predicate)) {
            return;
        }

        /**
         * @var class-string<Model> $model a resolver reads one model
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

    /** @phpstan-assert-if-true !'' $predicate */
    private static function hasPredicate(mixed $predicate): bool
    {
        return $predicate !== '';
    }
}
