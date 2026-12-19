<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ExtractContracts\Readers;

use App\Engine\Options\Option;
use Tests\Fixtures\RefactorTools\ExtractContracts\Contracts\Shelf;

/**
 * Reads one book of a shelf it is given.
 */
final readonly class Reader
{
    public function __construct(private Shelf $shelf) {}

    /**
     * @return Option<string>
     */
    public function book(): Option
    {
        return $this->shelf->find('gardens');
    }
}
