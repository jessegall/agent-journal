<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Sharing\Data\SharePreviewData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class SharePreviewPart extends Component
{
    protected const string RENDERER = 'sharing/pages/sharing/SharePreviewPart';

    public function __construct(string $key, public readonly SharePreviewData $props)
    {
        parent::__construct($key);
    }
}
