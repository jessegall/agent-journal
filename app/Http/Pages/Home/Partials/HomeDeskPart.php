<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Partials;

use App\Data\Pages\HomeData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class HomeDeskPart extends Component
{
    protected const string RENDERER = 'web/pages/web/HomeDeskPart';

    public function __construct(string $key, public readonly HomeData $props)
    {
        parent::__construct($key);
    }
}
