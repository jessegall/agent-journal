<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Exceptions\ScopeRefused;
use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Subjects\StatusSubject;
use App\Support\Resolver\Scopes\Subjects\TypedSubject;
use BackedEnum;

/**
 * The scopes a read may declare, checked against the subject resolver that reads: a scope given by its class name is
 * made without arguments, the subject implements the contract each scope names, and a status or type is one of the
 * subject's own.
 */
final class ScopeCatalogue
{
    /**
     * The scopes as objects, each checked against the subject.
     *
     * @param  class-string  $subject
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
     * @param  class-string  $subject
     *
     * @throws ScopeRefused
     */
    private static function assertSupports(string $subject, Scope $scope): void
    {
        $contract = $scope->subjectContract();

        if (! Reflector::matchesType($subject, $contract)) {
            throw ScopeRefused::unsupported($subject, $scope::class, $contract);
        }

        if ($scope instanceof StatusScope && Reflector::extendsType($subject, StatusSubject::class)) {
            self::assertSubjectValue($subject, $scope->status, $subject::statusType());
        }

        if ($scope instanceof TypeScope && Reflector::extendsType($subject, TypedSubject::class)) {
            self::assertSubjectValue($subject, $scope->type, $subject::recordType());
        }
    }

    /**
     * @param  class-string  $subject
     * @param  class-string<BackedEnum>  $expected
     *
     * @throws ScopeRefused
     */
    private static function assertSubjectValue(string $subject, BackedEnum $value, string $expected): void
    {
        if (! Reflector::matchesType($value::class, $expected)) {
            throw ScopeRefused::foreignValue($subject, $value::class, $expected);
        }
    }
}
