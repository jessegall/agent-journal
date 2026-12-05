<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

/**
 * A fixture loader of the right shape: one library input in, one library answer out.
 */
final readonly class BookcaseRowsLoader
{
    public function __invoke(BookcaseRowsInput $input): BookcaseRowsData
    {
        return BookcaseRowsData::from(['titles' => [$input->bookcaseId]]);
    }
}
