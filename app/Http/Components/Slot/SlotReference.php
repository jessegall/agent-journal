<?php

declare(strict_types=1);

namespace App\Http\Components\Slot;

use App\Http\Components\Component\Component;
use App\Web\Declarations\ComponentSlot;
use App\Web\Values\WindowInstance;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class SlotReference extends Component
{
    protected const string RENDERER = 'components/Slot/SlotView';

    public function __construct(
        string $key,
        public readonly string $prop,
        public readonly string $path,
        public readonly string|Optional $resultKey = new Optional(),
    ) {
        parent::__construct($key);
    }

    public static function forSlot(string $key, ComponentSlot $slot, WindowInstance|null $instance): self
    {
        return self::from(['key' => $key, 'prop' => $slot->propFor($instance), 'path' => $slot->path]);
    }

    public function expecting(string $key): self
    {
        return clone ($this, ['resultKey' => $key]);
    }
}
