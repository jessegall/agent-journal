<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Windows;

use App\Http\Components\Component\NativeRenderer;
use App\Http\Components\Native\NativeWindow;
use App\Web\Attributes\CopyScoped;
use App\Web\Attributes\Live;
use App\Web\Attributes\Optional as OptionalProp;
use App\Web\Attributes\WindowOnly;
use Domain\Rules\Data\RulesPaneData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, NativeRenderer, WindowOnly, CopyScoped, OptionalProp, Live]
final class RulesWindow extends NativeWindow
{
    protected const string RENDERER = 'pages/rules/RulesPane';

    public function __construct(string $key, public readonly RulesPaneData $props)
    {
        parent::__construct($key);
    }
}
