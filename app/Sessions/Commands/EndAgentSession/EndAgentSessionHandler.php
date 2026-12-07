<?php

declare(strict_types=1);

namespace App\Sessions\Commands\EndAgentSession;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\CloseSessionStack\CloseSessionStackCommand;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Dtos\SessionOptions;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\None;
use PhpOption\Option;

/**
 * Ends a session whose driver has stopped: its live turn exits, its projects are released, its states close and its
 * token is revoked; the session a switch waited for then opens.
 */

#[Atomic]
#[RunContext(CommandEntry::DriverWorker, 'end agent session')]
final readonly class EndAgentSessionHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('agent')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, ReleaseSessionProjectsCommand|CloseSessionStackCommand|OpenSessionCommand, mixed, void>
     */
    public function handle(EndAgentSessionCommand $command): Generator
    {
        $session = $this->session->resolve();

        if (! $session->isDeparting()) {
            return;
        }

        $successor = $this->successorOptions($session);

        $this->stopWaitingWork($session);

        $sessionId = $session->id;

        yield new ReleaseSessionProjectsCommand($sessionId);
        yield new CloseSessionStackCommand($sessionId);

        $this->end($session);

        if ($successor->isDefined()) {
            yield new OpenSessionCommand($session->agent_id, $successor->get());
        }
    }

    /**
     * Drops the switch that waited for the session and exits its live turn.
     */
    private function stopWaitingWork(AgentSession $session): void
    {
        if ($session->switch !== null) {
            $session->deleteSessionSwitch();
        }

        $session->liveTurn?->exit();
    }

    /**
     * Marks the session ended now and revokes its token.
     */
    private function end(AgentSession $session): void
    {
        $session->endAt(CarbonImmutable::now());
        $session->sessionToken?->revokeAt(CarbonImmutable::now());
    }

    /**
     * What the session that follows runs on: what the waiting switch asked for, none when no switch waited or the
     * agent is retired.
     *
     * @return Option<SessionOptions>
     */
    private function successorOptions(AgentSession $session): Option
    {
        if ($session->agent->isRetired()) {
            return None::create();
        }

        return Option::fromValue($session->switch?->options);
    }
}
