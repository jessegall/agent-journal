<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Refusal;

use Illuminate\Http\Request;

final readonly class PanelLoader
{
    public function read(Request $request): string|null
    {
        return $request->header('X-Journal-Loader');
    }
}
