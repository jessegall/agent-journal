<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections\Partials;

use App\Connections\Data\FileWindowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class FileLinesPart extends Component
{
    protected const string RENDERER = 'connections/pages/connections/FileLinesPart';

    public function __construct(string $key, public readonly FileWindowData $props)
    {
        parent::__construct($key);
    }
}
