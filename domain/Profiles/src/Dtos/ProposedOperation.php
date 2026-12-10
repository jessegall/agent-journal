<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Domain\Profiles\Support\OperationRule;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Dto;

/**
 * One exact operation a proposed profile is granted, with the resources it asks for, as the proposal writes it.
 *
 * @deprecated
 */
final class ProposedOperation extends Dto
{
    /**
     * @param  list<ProposedResource>  $resources
     */
    public function __construct(
        public readonly string $name,
        #[DataCollectionOf(ProposedResource::class)]
        public readonly array $resources = [],
    ) {}

    public function toOperationRule(): OperationRule
    {
        $resources = array_map(fn (ProposedResource $resource) => $resource->toResourceRequest(), $this->resources);

        return new OperationRule(
            $this->name,
            $resources,
        );
    }
}
