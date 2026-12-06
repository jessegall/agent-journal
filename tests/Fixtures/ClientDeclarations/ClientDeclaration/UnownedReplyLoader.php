<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use Tests\Fixtures\ClientDeclarations\RecentNotesData;

/**
 * A fixture loader that answers with a Data the clientDeclaration does not declare among its types.
 */
final readonly class UnownedReplyLoader
{
    public function __invoke(VisibleItemInput $input): RecentNotesData
    {
        return RecentNotesData::from(['titles' => [$input->recordId]]);
    }
}
