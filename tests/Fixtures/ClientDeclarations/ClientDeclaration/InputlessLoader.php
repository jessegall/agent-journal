<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

/**
 * A fixture loader of the wrong shape: it takes no input Data.
 */
final readonly class InputlessLoader
{
    public function __invoke(): VisibleItemListData
    {
        return VisibleItemListData::from(['titles' => []]);
    }
}
