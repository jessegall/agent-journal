<?php

declare(strict_types=1);

namespace App\Http\Components\Slot;

use App\Http\Components\Layout\LayoutPartData;
use App\Terminals\Enums\LayoutTag;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutSlot extends LayoutPartData
{
    protected const string RENDERER = 'components/Slot/LayoutSlot';

    public function __construct(public readonly SlotReference $reference)
    {
        parent::__construct(LayoutTag::Slot, $reference->key, null, 'slot', null, null, [], []);
    }
}
