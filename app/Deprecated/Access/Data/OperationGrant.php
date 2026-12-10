<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Data;

use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Access\Data\ResourceRequest;

/**
 * A grant of one exact host operation, limited to the operands it lists; with none listed, wherever the policy's
 * scopes would otherwise allow it.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class OperationGrant extends Data
{
    /**
     * @param  list<ResourceRequest>  $resources
     */
    public function __construct(
        public readonly string $operation,
        #[DataCollectionOf(ResourceRequest::class)]
        public readonly array $resources,
    ) {}

    public function covers(AccessOperationDeclaration $operation): bool
    {
        if ($this->concernsOtherOperation($operation)) {
            return false;
        }

        return $this->resources === [] || $this->coversEveryResource($operation);
    }

    private function coversEveryResource(AccessOperationDeclaration $operation): bool
    {
        return array_all(
            $operation->resources,
            $this->isResourceGranted(...),
        );
    }

    private function isResourceGranted(ResourceRequest $resource): bool
    {
        return array_any(
            $this->resources,
            fn (ResourceRequest $granted) => $granted->type === $resource->type
                        && $granted->normalisedPath() === $resource->normalisedPath(),
        );
    }

    private function concernsOtherOperation(AccessOperationDeclaration $operation): bool
    {
        return $operation->name !== $this->operation;
    }
}
