<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use Spatie\LaravelData\Data;

final class RecentNotesData extends Data
{
    /**
     * @param  list<string>  $titles
     */
    public function __construct(
        public readonly array $titles,
    ) {}

}
