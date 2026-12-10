<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\EndAgentSession;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\CloseSessionStack\CloseSessionStackCommand;
use App\Deprecated\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Deprecated\Sessions\Dtos\SessionOptions;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use App\Deprecated\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;

/**
 * Ends a session whose driver has stopped: its live turn exits, its projects are released, its states close and its
 * token is revoked; the session a switch waited for then opens.
 *
 * @deprecated
 */

#[Atomic]
final readonly class EndAgentSessionHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('agent')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, ReleaseSessionProjectsCommand|CloseSessionStackCommand|OpenSessionCommand, mixed, void>
     */
    public function handle(EndAgentSessionCommand $command): Generator
    {
        $session = $this->session->byId($command->sessionId)->resolve();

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
