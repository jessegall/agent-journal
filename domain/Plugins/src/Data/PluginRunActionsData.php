<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What can be done with a check run: cancel it while it goes on, or start it again once it ended; each none for a
 * viewer who may only read it.
 */
#[TypeScript]
final class PluginRunActionsData extends JournalData
{
    /**
     * @param  Option<string>  $cancelHref
     * @param  Option<string>  $retryHref
     * @param  Option<string>  $checkoutHref  the page another checkout is chosen on, for one that cannot be read
     */
    public function __construct(
        public readonly Option $cancelHref,
        public readonly Option $retryHref,
        public readonly Option $checkoutHref,
    ) {}
}
