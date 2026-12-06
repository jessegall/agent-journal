<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Refusal;

use App\Bus\Contracts\CommandRefusal;
use App\Http\Responses\PageActionResponses;
use Illuminate\Http\RedirectResponse;

final readonly class NativeRefusal
{
    public function respond(PageActionResponses $responses): RedirectResponse
    {
        return $responses->backWith(CommandRefusal::CODE_FLASH_KEY, 'state_blocked')->withErrors(['command' => 'Refused']);
    }
}
