<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

/**
 * A domain that adds tabs to the Toolkits page.
 */
interface ToolkitsTabProvider
{
    /**
     * The tabs the domain adds, before the Toolkits page's own.
     *
     * @return list<class-string<ToolkitsTab>>
     */
    public function toolkitsTabs(): array;
}
