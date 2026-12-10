<?php

declare(strict_types=1);

namespace App\Deprecated;

use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\CommandScope;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Middleware\GuardTickOrigin;
use App\Deprecated\Bus\MiddlewareDeclaration;
use App\Deprecated\Support\ProjectCode;

/**
 * Core's own commands and middleware, read at start-up beside the domains'.
 *
 * @deprecated
 */
final class CoreCommandCatalogue
{
    /**
     * @return list<class-string<Command<mixed>>>
     */
    public static function commands(): array
    {
        // Each subject keeps its commands in its own Commands folder, one or two levels down (app/Agents/Drivers).
        $direct = ProjectCode::in(__DIR__.'/*/Commands/*', Command::class);
        $nested = ProjectCode::in(__DIR__.'/*/*/Commands/*', Command::class);

        return [
            ...$direct,
            ...$nested,
        ];
    }

    /**
     * @return list<MiddlewareDeclaration>
     */
    public static function middleware(): array
    {
        return [
            MiddlewareDeclaration::inside(GuardTickOrigin::class, CommandScope::all()),
        ];
    }

    /**
     * Core as an owner of commands: every core command and class may be used by the domains.
     */
    public static function owner(): CommandOwner
    {
        return new CommandOwner(
            name: CommandOwner::CORE,
            namespace: __NAMESPACE__,
            domainClass: CommandOwner::CORE,
            commands: self::commands(),
            middleware: self::middleware(),
            requires: [],
        );
    }
}
