<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What only an owner of the journal sets for a project's plugin: whether the project's owner may update it, and the
 * checkout it works in.
 */
#[TypeScript]
final class ProjectPluginAccessFormData extends JournalData
{
    /**
     * @param  Option<string>  $accessHref  none until the plugin was on for the project once
     * @param  list<PluginCheckoutData>  $checkouts
     * @param  Option<string>  $checkoutId  none while the project has no checkout
     * @param  Option<string>  $checkoutHref  where another checkout is sent while the plugin is on
     */
    public function __construct(
        public readonly bool $managersMayUpdate,
        public readonly Option $accessHref,
        #[DataCollectionOf(PluginCheckoutData::class)]
        public readonly array $checkouts,
        public readonly Option $checkoutId,
        public readonly Option $checkoutHref,
    ) {}
}
