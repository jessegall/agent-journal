<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Domains\Contracts\DomainObjectResolver;
use Domain\Toolkits\Contracts\ToolkitsTab;
use Domain\Toolkits\Contracts\ToolkitsTabProvider;

/**
 * Reads the tabs the running domains add to the Toolkits page.
 */
final readonly class ToolkitsTabReader
{
    public function __construct(private DomainObjectResolver $objects) {}

    /**
     * The added tabs, in the order of their domains.
     *
     * @return list<ToolkitsTab>
     */
    public function tabs(): array
    {
        return $this->objects->objectsOf(ToolkitsTabProvider::class, self::tabsOf(...));
    }

    /**
     * The tab classes the domain adds.
     *
     * @param  ToolkitsTabProvider  $domain
     * @return list<class-string<ToolkitsTab>>
     */
    private static function tabsOf(ToolkitsTabProvider $domain): array
    {
        return $domain->toolkitsTabs();
    }
}
