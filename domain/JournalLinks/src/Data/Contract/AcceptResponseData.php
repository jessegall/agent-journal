<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\CommandData;
use Domain\JournalLinks\Dto\JoinedHost;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Support\ChangeTypeFilter;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\OutsideName;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What the host gives a journal that joined: the link, the name of the chat, its own name and who takes part here.
 */
final class AcceptResponseData extends CommandData
{
    /**
     * The most letters of the name of a chat.
     */
    private const int LABEL_CHARACTER_LIMIT = 120;

    /**
     * @param  string  $link
     * @param  JournalNameData  $journal
     * @param  list<MemberData>  $members
     * @param  string  $label
     * @param  list<int>  $speaks
     * @param  list<mixed>  $knows  the kinds of change it understands
     */
    public function __construct(
        #[Regex('/^[0-9A-Za-z]{1,26}$/D')]
        public readonly string $link,
        public readonly JournalNameData $journal,
        #[Max(20)]
        #[DataCollectionOf(MemberData::class)]
        public readonly array $members,
        public readonly string $label,
        public readonly array $speaks = [],
        public readonly array $knows = [],
    ) {}

    /**
     * The response of this journal, with every type of change it understands.
     *
     * @param  string  $link
     * @param  JournalNameData  $journal
     * @param  list<MemberData>  $members
     * @param  string  $label
     * @return self
     */
    public static function ofLink(string $link, JournalNameData $journal, array $members, string $label): self
    {
        return new self(
            $link,
            $journal,
            $members,
            $label,
            ContractVersion::SPOKEN,
            ContractVersion::KNOWN_TYPES,
        );
    }

    /**
     * The name of the chat, as this journal keeps and shows it.
     */
    public function safeLabel(): string
    {
        return OutsideName::of($this->label, self::LABEL_CHARACTER_LIMIT);
    }

    /**
     * What this journal keeps of the host.
     */
    public function host(): JoinedHost
    {
        return new JoinedHost($this->link, $this->journal->safeName(), ChangeTypeFilter::of($this->knows));
    }

    /**
     * Who takes part from there.
     *
     * @return list<NewRemoteMember>
     */
    public function remoteMembers(): array
    {
        return array_map(static fn (MemberData $member): NewRemoteMember => $member->remoteMember(), $this->members);
    }
}
