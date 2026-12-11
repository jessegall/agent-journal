<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Refusal;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class RefusalShare
{
    private const string CODE_ALIAS = 'refusal_code';

    public function share(Request $request): mixed
    {
        return $request->session()->get('refusal_code');
    }

    public function respond(RedirectResponse $redirect): RedirectResponse
    {
        return $redirect->with('refusal_code', 'state_blocked');
    }

    public function remember(Request $request): void
    {
        $key = self::CODE_ALIAS;
        $request->session()->put($key, 'state_blocked');
    }

    public function carried(Request $request): mixed
    {
        $code = 'refusal_code';

        return $request->session()->get($code);
    }
}
