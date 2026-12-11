<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

/**
 * A fixture loader of the right shape: one clientDeclaration input in, one clientDeclaration answer out.
 */
final readonly class VisibleItemLoader
{
    public function __invoke(VisibleItemInput $input): VisibleItemListData
    {
        return VisibleItemListData::from(['titles' => [$input->recordId]]);
    }
}
