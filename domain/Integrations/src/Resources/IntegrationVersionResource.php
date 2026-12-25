<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Models\DescribedService;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One version of an integration as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class IntegrationVersionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $serviceId
     * @param  string  $approverActorId
     * @param  Option<string>  $proposerActorId
     * @param  int  $number
     * @param  Option<int>  $restoredNumber
     * @param  string  $name
     * @param  IntegrationDefinitionData  $definition
     * @param  Carbon  $createdAt
     * @param  Option<DescribedServiceResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $serviceId,
        public readonly string $approverActorId,
        public readonly Option $proposerActorId,
        public readonly int $number,
        public readonly Option $restoredNumber,
        public readonly string $name,
        public readonly IntegrationDefinitionData $definition,
        public readonly Carbon $createdAt,
        #[RelatedResourceOf(DescribedService::class)]
        public readonly Option $root,
    ) {}
}
