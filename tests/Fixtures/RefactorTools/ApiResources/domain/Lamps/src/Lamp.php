<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src;

use App\Engine\Domains\DomainModel;
use Override;

/**
 * A lamp, a model its domain's API hands out.
 *
 * @property string $id
 * @property string $owner_id
 */
final class Lamp extends DomainModel
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LampResource
    {
        return LampResource::from($this);
    }

    /**
     * Whether the lamp burns.
     */
    public function isLit(): bool
    {
        return $this->owner_id !== 'nobody';
    }
}
