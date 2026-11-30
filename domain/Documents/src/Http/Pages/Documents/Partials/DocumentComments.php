<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Documents\Data\DocumentCommentsPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class DocumentComments extends Component
{
    protected const string RENDERER = 'pages/documents/DocumentComments';

    public function __construct(string $key, public readonly DocumentCommentsPartData $props)
    {
        parent::__construct($key);
    }
}
