<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Documents\Data\RecoverDraftPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RecoverForm extends Component
{
    protected const string RENDERER = 'pages/documents/RecoverForm';

    public function __construct(string $key, public readonly RecoverDraftPartData $props)
    {
        parent::__construct($key);
    }
}
