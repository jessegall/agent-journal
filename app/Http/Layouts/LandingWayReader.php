<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Reflection\Reflector;
use App\Http\Data\WayData;
use App\Http\Layouts\Contracts\LandingWay;
use App\Http\Layouts\Contracts\LandingWayProvider;
use Illuminate\Contracts\Container\Container;

/**
 * Reads the cards the enabled domains add to a list page's landing page.
 */
final readonly class LandingWayReader
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The cards added to the page, in the order the domains are enabled.
     *
     * @param  ListPageLayout<*>  $page
     * @return list<WayData>
     */
    public function waysOf(ListPageLayout $page): array
    {
        $classes = $this->domains->classesOf(
            LandingWayProvider::class,
            static fn (LandingWayProvider $domain): array => $domain->landingWays(),
        );

        $ways = [];

        foreach ($classes as $class) {
            /**
             * @var LandingWay $way
             */
            $way = $this->container->make($class);

            if (Reflector::matchesType($page::class, $way->page())) {
                $ways[] = $way->way();
            }
        }

        return $ways;
    }
}
