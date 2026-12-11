<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use Spatie\LaravelData\Data;

/**
 * What a fixture loader of the clientDeclaration answers: the titles on a record.
 */
final class VisibleItemListData extends Data
{
    /**
     * @param  list<string>  $titles
     */
    public function __construct(public readonly array $titles) {}
}
