<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Documents\Data\RecordLinksPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RecordLinks extends Component
{
    protected const string RENDERER = 'pages/documents/RecordLinks';

    public function __construct(string $key, public readonly RecordLinksPartData $props)
    {
        parent::__construct($key);
    }
}
