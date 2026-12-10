<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Data;

use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Data\StartableProfileData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What an agent may dispatch a child with: every current profile, and the driver, account, model and effort of its
 * own session, which a child may take as they are.
 *
 * @deprecated
 */
#[MapOutputName(SnakeCaseMapper::class)]
final class DispatchOptionsData extends Data
{
    /**
     * @param  list<StartableProfileData>  $profiles
     */
    public function __construct(
        #[DataCollectionOf(StartableProfileData::class)]
        public readonly array $profiles,
        public readonly DriverKey $driver,
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The options of the agent running this session.
     *
     * @param  list<StartableProfileData>  $profiles
     */
    public static function ofSession(string $sessionId, array $profiles): self
    {
        $session = AgentSessionResolver::one($sessionId)->resolve();

        return new self($profiles, $session->driver_key, $session->account_id, $session->model, $session->effort);
    }
}
