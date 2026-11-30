<?php

declare(strict_types=1);

namespace App\Http\Pages\Activity\Partials;

use App\Agents\Activity\Data\ActivityWindowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class ActivityFeedPart extends Component
{
    protected const string RENDERER = 'web/pages/web/ActivityFeedPart';

    public function __construct(string $key, public readonly ActivityWindowData $props)
    {
        parent::__construct($key);
    }
}
