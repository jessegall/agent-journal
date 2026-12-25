<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The repositories a user can put on the list of a chat.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatRepositoryPickerData extends JournalData
{
    /**
     * @param  list<RepositoryGroupData>  $groups
     * @param  bool  $isCutOff  whether an account reads more than are listed
     * @param  Option<string>  $failure  why an account could not list its own
     * @param  Option<string>  $notReached  the pasted address none of the accounts reaches
     */
    public function __construct(
        #[DataCollectionOf(RepositoryGroupData::class)]
        public readonly array $groups,
        public readonly bool $isCutOff,
        public readonly Option $failure,
        public readonly Option $notReached,
    ) {}
}
