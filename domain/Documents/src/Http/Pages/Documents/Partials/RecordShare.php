<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Documents\Data\RecordSharePartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RecordShare extends Component
{
    protected const string RENDERER = 'pages/documents/RecordShare';

    public function __construct(string $key, public readonly RecordSharePartData $props)
    {
        parent::__construct($key);
    }
}
