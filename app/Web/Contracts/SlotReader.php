<?php

declare(strict_types=1);

namespace App\Web\Contracts;

use App\Http\Components\Component\Component;
use App\Web\Creation\SurfaceContext;
use App\Web\Declarations\ComponentSlot;
use Spatie\LaravelData\Data;

interface SlotReader
{
    /** The slot's input as the visit sent it, checked; none when the slot takes no input. */
    public function validate(SurfaceContext $context, ComponentSlot $slot): Data|null;

    /** The component that fills the slot for this visit. */
    public function read(SurfaceContext $context, ComponentSlot $slot): Component;
}
