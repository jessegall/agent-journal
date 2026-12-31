<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Attributes\KeyedByName;

/**
 * What a plugin printed for its dashboard, once the journal read all of it.
 */
final readonly class Dashboard
{
    /**
     * @param  string  $start  the key of its first page
     * @param  non-empty-list<DashboardPage>  $pages
     * @param  array<string, float|int>  $keep  the numbers to keep with the date, by their name
     */
    public function __construct(
        public string $start,
        public array $pages,
        #[KeyedByName('the name of each number to keep')]
        public array $keep,
    ) {}
}
