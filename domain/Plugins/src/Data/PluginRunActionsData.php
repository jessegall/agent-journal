<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What can be done with a check run: cancel it while it goes on, start it again once it ended, give its findings to an
 * agent, none of it for a viewer who may only read it, and have an agent review it.
 */
#[TypeScript]
final class PluginRunActionsData extends JournalData
{
    /**
     * @param  Option<string>  $cancelHref
     * @param  Option<string>  $retryHref
     * @param  Option<string>  $projectHref  the page of the plugin on the project
     * @param  Option<string>  $reviewHref  none while it cannot be reviewed or an agent reviews it
     * @param  bool  $canGive
     * @param  Option<string>  $checkoutHref  the page another checkout is chosen on, for one that cannot be read
     */
    public function __construct(
        public readonly Option $cancelHref,
        public readonly Option $retryHref,
        public readonly Option $projectHref,
        public readonly Option $reviewHref,
        public readonly bool $canGive,
        public readonly Option $checkoutHref,
    ) {}
}
