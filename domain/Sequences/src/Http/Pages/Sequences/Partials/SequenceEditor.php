<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Sequences\Data\SequenceEditorPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class SequenceEditor extends Component
{
    protected const string RENDERER = 'pages/sequences/SequenceEditor';

    public function __construct(string $key, public readonly SequenceEditorPartData $props)
    {
        parent::__construct($key);
    }
}
