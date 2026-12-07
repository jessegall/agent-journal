<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\CommandDeclarationSet;
use App\Bus\CommandOwner;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Contracts\Pipe;
use App\Bus\MiddlewareDeclaration;
use App\Bus\RegisteredMiddleware;
use App\Bus\Support\Bootstrap\SharedBindingCheck;
use App\Bus\Support\Exceptions\MiddlewareDeclarationInvalid;
use App\Bus\Support\Exceptions\MiddlewareListedTwice;
use App\States\Engine\Enums\CommandScopeType;
use App\Support\Reflection\Reflector;

/**
 * Checks every middleware declaration: a CommandMiddleware in its owner's Middleware folder, built fresh,
 * listed once per scope, and scoped to an installed owner or to a command its owner may name.
 */
final readonly class CheckCommandMiddleware implements Pipe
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

                SharedBindingCheck::check(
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

        if (self::cannotNameCommandOwner($commandOwner, $owner, $canName)) {
            throw MiddlewareDeclarationInvalid::for(
                $declaration->middleware,
                "its owner may not name {$scope->target}: it is neither its own nor of an owner it requires",
            );
        }
    }

    /** @param  array<array-key, mixed>  $seen */
    private function hasSeenBinding(array $seen, string $key): bool
    {
        return isset($seen[$key]);
    }

    /** @param  array<array-key, mixed>  $ownerClasses */
    private static function hasForeignScopeOwner(\App\Bus\CommandScope $scope, array $ownerClasses): bool
    {
        return $scope->type === CommandScopeType::Owner && ! in_array($scope->target, $ownerClasses, true);
    }

    private static function cannotNameCommandOwner(
        \App\Bus\CommandOwner $commandOwner,
        \App\Bus\CommandOwner $owner,
        bool $canName,
    ): bool
    {
        return $commandOwner !== $owner && ! $canName;
    }
}
