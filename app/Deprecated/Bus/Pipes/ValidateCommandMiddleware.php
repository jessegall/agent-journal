<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\CommandDeclarationSet;
use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\CommandScope;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\MiddlewareDeclaration;
use App\Deprecated\Bus\RegisteredMiddleware;
use App\Deprecated\Bus\Support\Bootstrap\SharedBindingValidator;
use App\Deprecated\Bus\Support\Exceptions\MiddlewareDeclarationInvalid;
use App\Deprecated\Bus\Support\Exceptions\MiddlewareListedTwice;
use App\Deprecated\States\Engine\Enums\CommandScopeType;
use App\Engine\Reflection\Reflector;

/**
 * Checks every middleware declaration: a CommandMiddleware in its owner's Middleware folder, built fresh,
 * listed once per scope, and scoped to an installed owner or to a command its owner may name.
 *
 * @deprecated
 */
final readonly class ValidateCommandMiddleware implements Pipe
{
    public function handle(CommandDeclarationSet $declarations): CommandDeclarationSet
    {
        $registered = [];
        $seen = [];
        $commandOwners = $declarations->commandOwners();
        $ownerClasses = array_map(static fn (CommandOwner $owner) => $owner->domainClass, $declarations->owners);

        foreach ($declarations->owners as $owner) {
            foreach ($owner->middleware as $declaration) {
                $class = $declaration->middleware;
                $key = $declaration->identity();

                if (! Reflector::factory()->isSubclassOf($class, CommandMiddleware::class)) {
                    throw MiddlewareDeclarationInvalid::for($class, 'it is no class implementing CommandMiddleware');
                }

                if (! $owner->holdsIn('Middleware', $class)) {
                    throw MiddlewareDeclarationInvalid::for(
                        $class,
                        "it is not in {$owner->name}'s Middleware folder",
                    );
                }

                if ($this->hasSeenBinding($seen, $key)) {
                    throw MiddlewareListedTwice::for($class);
                }

                SharedBindingValidator::validate(
                    $class,
                    static fn (string $problem) => MiddlewareDeclarationInvalid::for($class, $problem),
                );

                self::assertScope($owner, $declaration, $commandOwners, $ownerClasses);
                $seen[$key] = true;
                $registered[] = new RegisteredMiddleware($owner->name, $declaration);
            }
        }

        return $declarations->withMiddleware($registered);
    }

    /**
     * @param  array<string, CommandOwner>  $owners
     * @param  list<string>  $ownerClasses
     */
    private static function assertScope(
        CommandOwner $owner,
        MiddlewareDeclaration $declaration,
        array $owners,
        array $ownerClasses,
    ): void {
        $scope = $declaration->scope;

        if (self::hasForeignScopeOwner($scope, $ownerClasses)) {
            throw MiddlewareDeclarationInvalid::for(
                $declaration->middleware,
                "its scope names {$scope->target}, which is no installed owner",
            );
        }

        if ($scope->type !== CommandScopeType::Command) {
            return;
        }

        $commandOwner = $owners[$scope->target] ?? null;

        if ($commandOwner === null) {
            throw MiddlewareDeclarationInvalid::for(
                $declaration->middleware,
                "its scope names {$scope->target}, which is no registered command",
            );
        }

        $canName = $commandOwner->name === CommandOwner::CORE || $owner->requiresOwner($commandOwner->name);

        if (self::hasInaccessibleCommandOwner($commandOwner, $owner, $canName)) {
            throw MiddlewareDeclarationInvalid::for(
                $declaration->middleware,
                "its owner may not name {$scope->target}: it is neither its own nor of an owner it requires",
            );
        }
    }

    /**
     * @param  array<array-key, mixed>  $seen
     */
    private function hasSeenBinding(array $seen, string $key): bool
    {
        return isset($seen[$key]);
    }

    /**
     * @param  array<array-key, mixed>  $classes
     */
    private static function hasForeignScopeOwner(CommandScope $scope, array $classes): bool
    {
        return $scope->type === CommandScopeType::Owner && ! in_array($scope->target, $classes, true);
    }

    private static function hasInaccessibleCommandOwner(
        CommandOwner $commandOwner,
        CommandOwner $owner,
        bool $canName,
    ): bool {
        return $commandOwner !== $owner && ! $canName;
    }
}
