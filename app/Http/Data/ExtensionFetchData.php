<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How the viewer's last look at a link stands.
 */
#[TypeScript]
final class ExtensionFetchData extends JournalData
{
    /**
     * @param  ExtensionFetchState  $state
     * @param  string  $title  what is looked at, or what was not found
     * @param  Option<string>  $text
     * @param  list<ExtensionAccountData>  $accounts
     * @param  Option<string>  $connectHref  none while no account can be connected
     * @param  string  $connectLabel
     * @param  string  $againText
     * @param  Option<string>  $href  the page of what was found
     * @param  Option<string>  $asked  the id the page gave the look
     */
    public function __construct(
        public readonly ExtensionFetchState $state,
        public readonly string $title,
        public readonly Option $text,
        #[DataCollectionOf(ExtensionAccountData::class)]
        public readonly array $accounts,
        public readonly Option $connectHref,
        public readonly string $connectLabel,
        public readonly string $againText,
        public readonly Option $href,
        public readonly Option $asked,
    ) {}
}
