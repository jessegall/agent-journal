<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Access\Data\OperationGrant;
use App\Access\Data\ResourceRequest;

/**
 * One exact operation a proposal grants, limited to the resources it lists.
 *
 * @deprecated
 */
final readonly class OperationRule
{
    /**
     * @param  list<ResourceRequest>  $resources
     */
    public function __construct(
        public string $name,
        public array $resources,
    ) {}

    public function grant(): OperationGrant
    {
        return OperationGrant::from(['operation' => $this->name, 'resources' => $this->resources]);
    }
}
