<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the dialog that invites another journal shows: the invites that still work, and whether one can be made.
 */
#[TypeScript]
final class InviteJournalContentData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $address  the address of this journal as it is now
     * @param  bool  $isPublic  whether another journal can reach it there
     * @param  list<JournalInviteItemData>  $invites
     * @param  Option<string>  $settingsHref  where an owner of the journal opens a tunnel; none for anyone else
     * @param  Option<string>  $label  the name it starts with; none for a chat of which there was none before
     */
    public function __construct(
        public readonly string $title,
        public readonly string $address,
        public readonly bool $isPublic,
        #[DataCollectionOf(JournalInviteItemData::class)]
        public readonly array $invites,
        public readonly Option $settingsHref,
        public readonly Option $label,
    ) {}
}
