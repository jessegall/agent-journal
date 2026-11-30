<?php

declare(strict_types=1);

namespace App\Web\Contracts;

use App\Http\Components\Component\Component;
use App\Web\Creation\SurfaceContext;
use App\Web\Declarations\ComponentSlot;
use Spatie\LaravelData\Data;

interface SlotReader
{
    public function validate(SurfaceContext $context, ComponentSlot $slot): Data|null;

    public function read(SurfaceContext $context, ComponentSlot $slot): Component;
}
