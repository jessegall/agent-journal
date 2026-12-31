<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

final readonly class ClearByInterfaceController
{
    public function __construct(private ClearedShelves $cleared, private PageActionResponder $responder) {}

    public function __invoke(NamedShelfRequest $request): RedirectResponse
    {
        $this->cleared->add($request->string('shelf')->toString());

        return $this->responder->backWithNotice('Cleared');
    }
}
