<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What the host gives a journal that joined: the link, the name of the chat, its own name and who takes part here.
 */
final class AcceptAnswerData extends JournalData
{
    /**
     * @param  list<int>  $speaks
     * @param  list<string>  $knows
     * @param  string  $link
     * @param  string  $label
     * @param  JournalNameData  $journal
     * @param  list<MemberData>  $members
     */
    public function __construct(
        public readonly array $speaks,
        public readonly array $knows,
        public readonly string $link,
        public readonly string $label,
        public readonly JournalNameData $journal,
        #[DataCollectionOf(MemberData::class)]
        public readonly array $members,
    ) {}
}
