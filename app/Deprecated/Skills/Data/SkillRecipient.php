<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use App\Deprecated\Skills\Data\StartProfile;
use App\Deprecated\Skills\Data\ProviderKey;

/**
 * The facts every skill condition of one boundary reads: who acts, its session, environment, start profile with what
 * it grants, driver and provider. A driver or provider the start does not resolve is null, and the
 * conditions that need it answer unavailable. It holds no token or secret.
 *
 * @deprecated
 */
final class SkillRecipient extends Data
{
    /**
     * The one environment an installation of version 6 runs.
     */
    public const string ENVIRONMENT = 'main';

    public function __construct(
        public readonly ActorReference $actor,
        #[Ulid]
        public readonly string $sessionId,
        public readonly string $environment,
        public readonly StartProfile $profile,
        public readonly DriverKey|null $driver = null,
        public readonly ProviderKey|null $provider = null,
    ) {}
}
