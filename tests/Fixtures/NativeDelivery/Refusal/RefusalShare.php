<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Refusal;

use App\Bus\Contracts\CommandRefusal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class RefusalShare
{
    public function share(Request $request): mixed
    {
        return $request->session()->get(CommandRefusal::CODE_FLASH_KEY);
    }

    public function respond(RedirectResponse $redirect): RedirectResponse
    {
        return $redirect->with('refusal_code', 'state_blocked');
    }
}
