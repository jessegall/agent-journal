<?php

declare(strict_types=1);

namespace App\Http\Windows;

use App\Http\Components\Component\NativeRenderer;
use App\Http\Components\Native\NativeWindow;
use App\Web\Attributes\CopyScoped;
use App\Web\Attributes\Live;
use App\Web\Attributes\Optional as OptionalProp;
use App\Web\Attributes\WindowOnly;
use App\Asks\Data\AskInboxPaneData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, NativeRenderer, WindowOnly, CopyScoped, OptionalProp, Live]
final class AskInboxWindow extends NativeWindow
{
    protected const string RENDERER = 'web/pages/web/AskInboxPane';

    public function __construct(string $key, public readonly AskInboxPaneData $props)
    {
        parent::__construct($key);
    }
}
