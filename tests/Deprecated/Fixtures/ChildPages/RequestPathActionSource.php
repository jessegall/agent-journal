<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPages;

use App\Deprecated\Http\Pages\ChildPages\Contracts\PageActionSource;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use Illuminate\Http\Request;

/**
 * An action source whose one action is labelled with the path of the request it was made for.
 */
final readonly class RequestPathActionSource implements PageActionSource
{
    public function __construct(private Request $request) {}

    public function actionsFor(string $targetId): array
    {
        return [PageActionData::visit($this->request->path(), "/{$targetId}")];
    }
}
