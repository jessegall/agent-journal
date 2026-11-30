<?php

declare(strict_types=1);

namespace App\Http\Windows;

use App\Events\Web\AgentActivityChanged;
use App\Agents\Activity\Data\ActivityPaneData;
use App\Http\Components\Component\NativeRenderer;
use App\Http\Components\Native\NativeWindow;
use App\Web\Attributes\CopyScoped;
use App\Web\Attributes\Live;
use App\Web\Attributes\Optional as OptionalProp;
use App\Web\Attributes\WindowOnly;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, NativeRenderer, WindowOnly, CopyScoped, OptionalProp, Live([AgentActivityChanged::class])]
final class ActivityWindow extends NativeWindow
{
    protected const string RENDERER = 'web/pages/web/ActivityPane';

    public function __construct(string $key, public readonly ActivityPaneData $props)
    {
        parent::__construct($key);
    }
}
