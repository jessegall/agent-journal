<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One page of a dashboard, with blocks the journal can show.
 */
final readonly class DashboardPage
{
    /**
     * @param  string  $key
     * @param  string  $title
     * @param  list<array<string, mixed>>  $blocks  as the plugin gave them, each of a type the journal knows
     * @param  Option<string>  $parent  the key of the page the way back leads to
     */
    public function __construct(
        public string $key,
        public string $title,
        public array $blocks,
        public Option $parent = new None(),
    ) {}
}
