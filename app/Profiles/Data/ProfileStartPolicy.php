<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Access\Data\AccessPolicy;
use App\Access\Dtos\AccessDecision;
use App\Access\Dtos\AccessOperationDeclaration;
use App\Agents\Enums\ExecutionModeType;
use App\Drivers\DriverKey;
use App\Processes\Data\ExecutionBudget;
use App\Profiles\Enums\PolicyOriginType;
use App\Profiles\ProfileKey;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\StopConditionList;
use App\Sessions\Dtos\StartPolicy;
use App\Support\AgentImage;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * How a profile's agent is started: its driver and whether a start may choose another, the models it allows (none
 * listed allows any), what it may do, the conditions it must pass before it stops, where it runs, and where each of
 * those came from. Its execution policy names no workspace: each start's frozen policy carries its agent's.
 */
#[MapName(SnakeCaseMapper::class)]
final class ProfileStartPolicy extends Data
{
    public const string DEFAULT_IMAGE = 'journal-agent';

    public const array FIELDS = [
        'preferredDriver',
        'access',
        'stopConditions',
        'execution',
    ];

    /**
     * @param  DriverKey|null  $preferredDriver  the driver family a start preselects; any start may choose another
     */
    public function __construct(
        public readonly DriverKey|null $preferredDriver,
        public readonly AccessPolicy $access,
        public readonly StopConditionList $stopConditions,
        public readonly ExecutionPolicy $execution,
        public readonly ProfileProvenance $provenance,
    ) {}

    /**
     * The global defaults of the type for a preferred driver: every policy field from the defaults, a required
     * container running the journal's agent image.
     */
    public static function defaultsFor(
        ProfileBase $type,
        DriverKey|null $preferredDriver,
        string $configurationDigest,
        AgentImage $image,
    ): self {
        $access = $type->defaultAccess();
        $stopConditions = StopConditionList::of($type->defaultStopConditions());
        $execution = self::defaultExecution($type, $image);

        $provenance = ProfileProvenance::from([
            'configuration_digest' => $configurationDigest,
            'origins' => array_map(fn (string $field) => FieldOrigin::from([
                'field' => $field,
                'origin' => PolicyOriginType::GlobalDefault,
            ]), self::FIELDS),
        ]);

        return new self(
            $preferredDriver,
            $access,
            $stopConditions,
            $execution,
            $provenance,
        );
    }

    /**
     * Where a type runs by default: on the protected host, or in a required container of the journal's agent image.
     */
    private static function defaultExecution(ProfileBase $type, AgentImage $image): ExecutionPolicy
    {
        $mode = $type->defaultExecutionMode();
        $reference = $mode === ExecutionModeType::RequiredContainer ? $image->reference : null;

        return new ExecutionPolicy($mode, $reference, ExecutionBudget::defaults(), []);
    }

    public function withPreferredDriver(DriverKey|null $driver): self
    {
        return self::from([
            'preferred_driver' => $driver,
            'access' => $this->access,
            'stop_conditions' => $this->stopConditions,
            'execution' => $this->execution,
            'provenance' => $this->provenance,
        ]);
    }

    /**
     * The hash of the activated configuration this policy came from.
     */
    public function configurationDigest(): string
    {
        return $this->provenance->configurationDigest;
    }

    public function allowsOperation(AccessOperationDeclaration $operation): bool
    {
        return $this->access->allows($operation);
    }

    public function decide(AccessOperationDeclaration $operation): AccessDecision
    {
        return $this->access->decide($operation);
    }

    public function startPolicyOf(ProfileKey|null $profileKey, int|null $revision): StartPolicy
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
}
