<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Profiles\Data\ProfileScriptData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class ScriptEditorPart extends Component
{
    protected const string RENDERER = 'scripts/pages/scripts/ScriptEditorPart';

    public function __construct(string $key, public readonly ProfileScriptData $props)
    {
        parent::__construct($key);
    }
}
