<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddCallArguments;

final readonly class Library
{
    /**
     * @return list<Shelf>
     */
    public function shelves(): array
    {
        return [new Shelf(80, label: 'oak'), new Shelf(120, label: 'pine')];
    }
}
