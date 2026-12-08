<?php

declare(strict_types=1);

namespace App\Skills\Commands\RequestSkillRead;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Data\RequestedSkillRead;
use App\Skills\Events\SkillReadRequested;
use App\Skills\Exceptions\SkillReadRefused;
use App\Support\Resolver\Attributes\Bind;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Support\Str;

#[Atomic]
final readonly class RequestSkillReadHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, RequestedSkillRead>
     *
     * @throws SkillReadRefused
     */
    public function handle(RequestSkillReadCommand $command): Generator
    {
        $session = $this->session->resolve();

        $keys = $command->skillKeys;

        self::assertReadable($session, $keys);

        if ($this->hasKeys($keys)) {
            yield $this->afterCommit(self::readRequest($session, $keys));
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
    private static function assertReadable(AgentSession $session, array $keys): void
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
    private static function readRequest(AgentSession $session, array $keys): SkillReadRequested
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
