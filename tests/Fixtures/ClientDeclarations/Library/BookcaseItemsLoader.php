<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

/**
 * A fixture loader of the right shape: one library input in, one library answer out.
 */
final readonly class BookcaseItemsLoader
{
    public function __invoke(BookcaseItemsInput $input): BookcaseItemsData
    {
        return BookcaseItemsData::from(['titles' => [$input->bookcaseId]]);
    }
}
