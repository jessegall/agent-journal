<?php

declare(strict_types=1);

namespace App;

use App\Agents\Commands\ApplyAgentRestart\ApplyAgentRestartHandler;
use App\Agents\Commands\NotifyAgent\NotifyAgentCommand;
use App\Bus\CommandOwner;
use App\Bus\CommandScope;
use App\Bus\Contracts\Command;
use App\Bus\Dtos\TrustedChild;
use App\Bus\Dtos\TrustedChildEdge;
use App\Bus\Enums\CommandEntry;
use App\Bus\Middleware\GuardTickOrigin;
use App\Bus\MiddlewareDeclaration;
use App\Support\ProjectCode;

/**
 * Core's own commands and middleware, read at start-up beside the domains'.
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
     * The audited pairs whose child runs from a trusted entry as the journal itself: each producer method, its child
     * command and the entry, with the reason it was audited.
     *
     * @return list<TrustedChildEdge>
     */
    public static function trustedChildren(): array
    {
        $wakeAfterRestart = new TrustedChild(CommandEntry::EngineCleanup, 'A restart wakes its agent with a journal notice.');

        return [
            new TrustedChildEdge(ApplyAgentRestartHandler::class.'::handle', NotifyAgentCommand::class, $wakeAfterRestart),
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
