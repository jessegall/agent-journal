<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Scopes\Concerns;

use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\Contracts\ScopeValidator;
use App\Deprecated\Support\Resolver\Exceptions\ScopeRefused;

/**
 * Validates a list of scopes one by one: makes each scope given by its class name, then hands every scope to the
 * validator's own validateScope().
 *
 * @phpstan-require-implements ScopeValidator
 *
 * @deprecated
 */
trait ValidatesScopes
{
    /**
     * @param  list<Scope | class-string<Scope>>  $scopes
     * @return list<Scope>
     *
     * @throws ScopeRefused
     */
    public function validate(array $scopes): array
    {
        $made = array_map(self::madeScope(...), $scopes);

        foreach ($made as $scope) {
            $this->validateScope($scope);
        }

        return $made;
    }

    abstract protected function validateScope(Scope $scope): void;

    /**
     * @param  Scope | class-string<Scope>  $scope
     *
     * @throws ScopeRefused
     */
    private static function madeScope(Scope|string $scope): Scope
    {
        if (self::isScope($scope)) {
            return $scope;
        }

        $constructor = Reflector::of($scope)->constructor();

        $needsArguments = $constructor->isDefined() && $constructor->get()->requiredParameterCount() > 0;

        if ($needsArguments) {
            throw ScopeRefused::needsArguments($scope);
        }

        return new $scope();
    }

    /** @phpstan-assert-if-true Scope $scope */
    private static function isScope(Scope|string $scope): bool
    {
        return $scope instanceof Scope;
    }
}
