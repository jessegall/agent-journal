<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Refusal;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

final readonly class NativeRefusal
{
    public function respond(PageActionResponder $responses): RedirectResponse
    {
        return $responses->backWith(CommandRefusal::CODE_FLASH_KEY, 'state_blocked')->withErrors(['command' => 'Refused']);
    }
}
