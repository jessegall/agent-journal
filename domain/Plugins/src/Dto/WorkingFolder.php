<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Where work on a project is done: in one of its checkouts, or in the folder on a machine it is linked to.
 */
final readonly class WorkingFolder
{
    /**
     * @param  string  $projectId
     * @param  Option<string>  $checkoutId  none for the linked folder
     */
    public function __construct(public string $projectId, public Option $checkoutId = new None()) {}

    /**
     * Whether both are the same checkout, or the linked folder of the same project.
     */
    public function equals(self $other): bool
    {
        return $this->projectId === $other->projectId && $this->checkoutId->isSameAs($other->checkoutId);
    }
}
