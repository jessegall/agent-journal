<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use Domain\Chat\ChatDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account as the Integrations card of a chat shows it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatIntegrationData extends JournalData
{
    /**
     * @param  string  $key  the id of the account
     * @param  Icon  $icon
     * @param  string  $name  its service
     * @param  string  $line  what sets it apart, or what is wrong with it
     * @param  bool  $needsViewer  whether the viewer has to sign in to it
     * @param  bool  $isOff
     * @param  string  $access  what the agents may do with it, in a word
     * @param  list<ReaderChoiceData>  $choices  what the viewer can set; none for an account of somebody else
     * @param  Option<PageActionData>  $action  what helps instead: signing in, or turning off the account of somebody else
     * @param  Option<string>  $image  the address of the icon of its service
     */
    public function __construct(
        public readonly string $key,
        public readonly Icon $icon,
        public readonly string $name,
        public readonly string $line,
        public readonly bool $needsViewer,
        public readonly bool $isOff,
        public readonly string $access,
        #[DataCollectionOf(ReaderChoiceData::class)]
        public readonly array $choices,
        public readonly Option $action,
        public readonly Option $image = new None(),
    ) {}
}
