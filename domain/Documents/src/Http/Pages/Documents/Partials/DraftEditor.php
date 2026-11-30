<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Documents\Data\DraftEditorPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class DraftEditor extends Component
{
    protected const string RENDERER = 'pages/documents/DraftEditor';

    public function __construct(string $key, public readonly DraftEditorPartData $props)
    {
        parent::__construct($key);
    }
}
