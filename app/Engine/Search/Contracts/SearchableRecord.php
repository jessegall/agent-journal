<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Search\SearchHit;

/**
 * A record its Searchable says the texts of, which says how it shows among the results.
 */
interface SearchableRecord
{
    /**
     * How the record shows among the results.
     */
    public function searchHit(): SearchHit;
}
