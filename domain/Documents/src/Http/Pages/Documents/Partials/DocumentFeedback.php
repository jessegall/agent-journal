<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Documents\Data\DocumentFeedbackPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class DocumentFeedback extends Component
{
    protected const string RENDERER = 'pages/documents/DocumentFeedback';

    public function __construct(string $key, public readonly DocumentFeedbackPartData $props)
    {
        parent::__construct($key);
    }
}
