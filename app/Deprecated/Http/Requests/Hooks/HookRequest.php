<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Hooks;

use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Http\Requests\DataFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * One hook call from an authenticated agent: the driver in the address and the native payload in the body.
 *
 * @extends DataFormRequest<HookPayload>
 *
 * @deprecated
 */
#[Scoped]
final class HookRequest extends DataFormRequest
{
    public function driver(): string
    {
        return (string) $this->route('driver');
    }

    protected function dataClass(): string
    {
        return HookPayload::class;
    }
}
