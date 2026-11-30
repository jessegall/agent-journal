<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections\Partials;

use App\Connections\Data\ProjectWindowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class ProjectTreePart extends Component
{
    protected const string RENDERER = 'connections/pages/connections/ProjectTreePart';

    public function __construct(string $key, public readonly ProjectWindowData $props)
    {
        parent::__construct($key);
    }
}
