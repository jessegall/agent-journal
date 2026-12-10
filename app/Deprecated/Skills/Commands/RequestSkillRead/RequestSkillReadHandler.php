<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RequestSkillRead;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Skills\Data\RequestedSkillRead;
use App\Deprecated\Skills\Events\SkillReadRequested;
use App\Deprecated\Skills\Exceptions\SkillReadRefused;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Support\Str;
use App\Deprecated\Skills\Commands\RequestSkillRead\RequestSkillReadCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class RequestSkillReadHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, RequestedSkillRead>
     *
     * @throws SkillReadRefused
     */
    public function handle(RequestSkillReadCommand $command): Generator
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        $keys = $command->skillKeys;

        $this->assertReadable($session, $keys);

        if ($this->hasKeys($keys)) {
            yield $this->afterCommit($this->readRequest($session, $keys));
        }

        return new RequestedSkillRead($keys);
    }

    /**
     * Refuses an ended session and a skill the session was not handed.
     *
     * @param  list<string>  $keys
     *
     * @throws SkillReadRefused
     */
    private function assertReadable(AgentSession $session, array $keys): void
    {
        if (! $session->isActive()) {
            throw SkillReadRefused::sessionEnded($session->id);
        }

        foreach ($keys as $key) {
            if (! $session->hasSkill($key)) {
                throw SkillReadRefused::notHanded($key);
            }
        }
    }

    /**
     * The fact that asks the session to read the skills, with a fresh request id.
     *
     * @param  list<string>  $keys
     */
    private function readRequest(AgentSession $session, array $keys): SkillReadRequested
    {
        $requestId = strtolower((string) Str::ulid());
        $requestedAt = (int) CarbonImmutable::now()->format('Uu');

        return new SkillReadRequested($session->id, $keys, $requestId, $requestedAt);
    }

    /** @phpstan-assert-if-true !array{} $keys */
    private function hasKeys(mixed $keys): bool
    {
        return $keys !== [];
    }
}
