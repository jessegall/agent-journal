<?php

declare(strict_types=1);

namespace App\Mcp\Data;

use App\Drivers\DriverKey;
use Domain\Profiles\Models\Profile;
use App\Profiles\Resources\ProfileResource;
use App\Resolvers\Agents\AgentSessionResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What an agent may dispatch a child with: every current profile, and the driver, account, model and effort of its
 * own session, which a child may take as they are.
 */
#[MapOutputName(SnakeCaseMapper::class)]
final class DispatchOptionsData extends Data
{
    /**
     * @param  list<ProfileResource>  $profiles
     */
    public function __construct(
        #[DataCollectionOf(ProfileResource::class)]
        public readonly array $profiles,
        public readonly DriverKey $driver,
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The options of the agent running this session.
     */
    public static function ofSession(string $sessionId): self
    {
        $session = AgentSessionResolver::one($sessionId)->resolve();
        $current = ProfileResolver::current()->many()->resolve();

        return self::from([
            'profiles' => $current->values(),
            'driver' => $session->driver_key,
            'accountId' => $session->account_id,
            'model' => $session->model,
            'effort' => $session->effort,
        ]);
    }
}
