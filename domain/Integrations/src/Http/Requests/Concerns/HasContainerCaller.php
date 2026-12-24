<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests\Concerns;

use Domain\Integrations\Dto\ContainerCaller;

/**
 * A request out of an agent's container, whose middleware found who sends it.
 */
trait HasContainerCaller
{
    /**
     * Who the request comes from, as the middleware found it.
     */
    public function caller(): ContainerCaller
    {
        return $this->attributes->get(ContainerCaller::class);
    }
}
