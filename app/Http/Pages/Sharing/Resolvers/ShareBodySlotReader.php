<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Resolvers;

use App\Http\Pages\Sharing\Partials\Body;
use App\Web\Concerns\WithoutSlotInput;
use App\Web\Contracts\SlotReader;
use App\Web\Creation\SurfaceContext;
use App\Web\Creation\SurfacePayload;
use App\Web\Declarations\ComponentSlot;

final class ShareBodySlotReader implements SlotReader
{
    use WithoutSlotInput;

    public function read(SurfaceContext $context, ComponentSlot $slot): Body
    {
        return Body::hydrate(new SurfacePayload($context, ['key' => 'share-body']));
    }
}
