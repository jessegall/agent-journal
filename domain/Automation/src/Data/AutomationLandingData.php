<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\PageComponentData;
use App\Http\Data\ListLandingData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands beside the list of automations while none is chosen: the start of a new one.
 */
#[TypeScript]
final class AutomationLandingData extends ListLandingData
{
    public function __construct(public readonly AutomationStartData $start)
    {
        $component = PageComponentData::ofPage(self::class, 'components/start/StartLanding');

        parent::__construct(Optional::create(), [], [], $component);
    }
}
