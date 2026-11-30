<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Contracts;

use App\Http\Components\Component\Component;

interface NativePartProvider
{
    /** @return list<class-string<Component>> */
    public function nativeParts(): array;
}
