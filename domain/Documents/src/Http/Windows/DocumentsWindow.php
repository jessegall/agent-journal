<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Windows;

use App\Http\Components\Component\NativeRenderer;
use App\Http\Components\Native\NativeWindow;
use App\Web\Attributes\CopyScoped;
use App\Web\Attributes\Live;
use App\Web\Attributes\Optional as OptionalProp;
use App\Web\Attributes\WindowOnly;
use Domain\Documents\Data\DocumentsPaneData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, NativeRenderer, WindowOnly, CopyScoped, OptionalProp, Live]
final class DocumentsWindow extends NativeWindow
{
    protected const string RENDERER = 'pages/documents/DocumentsPane';

    public function __construct(string $key, public readonly DocumentsPaneData $props)
    {
        parent::__construct($key);
    }
}
