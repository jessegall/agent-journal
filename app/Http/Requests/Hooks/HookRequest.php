<?php

declare(strict_types=1);

namespace App\Http\Requests\Hooks;

use App\Drivers\Hooks\Dtos\HookPayload;
use App\Http\Requests\DataFormRequest;

/**
 * One hook call from an authenticated agent: the driver in the address and the native payload in the body.
 *
 * @extends DataFormRequest<HookPayload>
 */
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
