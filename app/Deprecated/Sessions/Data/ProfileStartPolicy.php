<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Dtos\AccessDecision;
use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Dtos\StartPolicy;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Sessions\Data\StopConditionList;
use App\Deprecated\Sessions\Data\ExecutionPolicy;
use App\Deprecated\Sessions\Data\ProfileOrigin;

/**
 * How a profile's agent is started: its driver and whether a start may choose another, the models it allows (none
 * listed allows any), what it may do, the conditions it must pass before it stops, where it runs, and where each of
 * those came from. Its execution policy names no workspace: each start's frozen policy carries its agent's.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProfileStartPolicy extends Data
{
    public const string DEFAULT_IMAGE = 'journal-agent';

    /**
     * @param  DriverKey|null  $preferredDriver  the driver family a start preselects; any start may choose another
     */
    public function __construct(
        public readonly DriverKey|null $preferredDriver,
        public readonly AccessPolicy $access,
        public readonly StopConditionList $stopConditions,
        public readonly ExecutionPolicy $execution,
        public readonly ProfileOrigin $origin,
    ) {}

    public function withPreferredDriver(DriverKey|null $driver = null): self
    {
        return self::from([
            'preferred_driver' => $driver,
            'access' => $this->access,
            'stop_conditions' => $this->stopConditions,
            'execution' => $this->execution,
            'origin' => $this->origin,
        ]);
    }

    /**
     * The hash of the activated configuration this policy came from.
     */
    public function configurationDigest(): string
    {
        return $this->origin->configurationDigest;
    }

    public function allowsOperation(AccessOperationDeclaration $operation): bool
    {
        return $this->access->allows($operation);
    }

    public function decide(AccessOperationDeclaration $operation): AccessDecision
    {
        return $this->access->decide($operation);
    }

    public function startPolicyOf(StartProfileKey|null $profileKey = null, int|null $revision = null): StartPolicy
    {
        return new StartPolicy(
            $this->access,
            $this->stopConditions,
            $this->execution,
            $profileKey,
            $revision,
            $this->configurationDigest(),
        );
    }

    /**
     * How an agent starts when no profile changes it: the default access, no stop condition and the default execution.
     */
    public static function defaults(): self
    {
        $runtime = ExecutionPolicy::defaults();
        $origin = ProfileOrigin::defaults();
        $access = AccessPolicy::defaults();
        $conditions = StopConditionList::of([]);

        return new self(null, $access, $conditions, $runtime, $origin);
    }
}
