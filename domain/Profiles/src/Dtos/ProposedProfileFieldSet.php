<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Drivers\DriverKey;
use App\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The fields of one proposed profile as the proposal writes them, besides its policy override; a label left out is
 * the profile's key.
 */
#[MapName(SnakeCaseMapper::class)]
final class ProposedProfileFieldSet extends Dto
{
    /**
     * @param  int|null  $tier  The tier of work that names the default model; without one the base type's tier.
     * @param  list<ProposedStopCondition>  $stopConditions
     * @param  list<ProposedRefusedGrant>  $refusedGrants  grants of its base this profile does not hold
     * @param  list<string>  $refusedCommands  application command classes the profile refuses outright
     * @param  bool|null  $canDispatchSubagents  whether its agents dispatch journal subagents; left out, its grants say
     * @param  bool  $canDispatchNativeSubagents  whether its agents may start their driver's own subagents
     */
    public function __construct(
        public readonly StartProfileKey $base,
        public readonly int|null $tier = null,
        public readonly string|null $label = null,
        public readonly string $description = '',
        public readonly string $instructions = '',
        public readonly DriverKey|null $preferredDriver = null,
        public readonly string|null $container = null,
        #[DataCollectionOf(ProposedStopCondition::class)]
        public readonly array $stopConditions = [],
        #[DataCollectionOf(ProposedRefusedGrant::class)]
        public readonly array $refusedGrants = [],
        public readonly array $refusedCommands = [],
        public readonly bool|null $canDispatchSubagents = null,
        public readonly bool $canDispatchNativeSubagents = false,
    ) {}

}
