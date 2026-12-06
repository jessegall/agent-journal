<?php

declare(strict_types=1);

namespace App\Sessions\Commands\EndAgentSession;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\CloseSessionStack\CloseSessionStackCommand;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Dtos\SessionOptions;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\None;
use PhpOption\Option;

/**
 * Ends a session whose driver has stopped: its live turn exits, its projects are released, its states close and its
 * token is revoked; the session a switch waited for then opens.
 */

#[AtomicChildren('Releasing the projects and opening the next session belong to the ending.')]
final readonly class EndAgentSessionHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, ReleaseSessionProjectsCommand|CloseSessionStackCommand|OpenSessionCommand, mixed, void>
     */
    public function handle(EndAgentSessionCommand $command): Generator
    {
        $session = $this->session->resolve();
        $agent = $session->agent()->firstOrFail();

        if (! $session->isDeparting()) {
            return;
        }

        $this->exitLiveTurn($session);

        yield new ReleaseSessionProjectsCommand($session->id);
        yield new CloseSessionStackCommand($session->id);

        $this->end($session);

        $session->switch?->delete();

        foreach ($this->successorOptions($session, $agent) as $options) {
            yield new OpenSessionCommand($agent->id, $options);
        }
    }

    private function exitLiveTurn(AgentSession $session): void
    {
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
    private function successorOptions(AgentSession $session, Agent $agent): Option
    {
        if ($agent->isRetired()) {
            return None::create();
        }

        return Option::fromValue($session->switch?->options());
    }
}
