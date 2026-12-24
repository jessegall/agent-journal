<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\CommandData;
use Domain\JournalLinks\Dto\NewHostLink;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Support\ChangeTypeFilter;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\LinkSecret;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a journal gives to join with an invite: the code, the key it made for the link, its name and who takes part.
 */
final class AcceptRequestData extends CommandData
{
    /**
     * @param  string  $code
     * @param  string  $key
     * @param  JournalNameData  $journal
     * @param  list<MemberData>  $members
     * @param  list<mixed>  $knows  the kinds of change it understands
     * @param  list<int>  $speaks
     */
    public function __construct(
        #[SensitiveParameter]
        #[Regex('/^'.LinkSecret::PATTERN.'$/D')]
        public readonly string $code,
        #[SensitiveParameter]
        #[Regex('/^'.LinkSecret::PATTERN.'$/D')]
        public readonly string $key,
        public readonly JournalNameData $journal,
        #[Min(1), Max(20)]
        #[DataCollectionOf(MemberData::class)]
        public readonly array $members,
        public readonly array $knows = [],
        public readonly array $speaks = ContractVersion::SPOKEN,
    ) {}

    /**
     * The request of this journal, with every type of change it understands.
     *
     * @param  string  $code
     * @param  string  $key
     * @param  JournalNameData  $journal
     * @param  list<MemberData>  $members
     * @return static
     */
    public static function new(
        #[SensitiveParameter]
        string $code,
        #[SensitiveParameter]
        string $key,
        JournalNameData $journal,
        array $members,
    ): static {
        return self::validateAndCreate([
            'code' => $code,
            'key' => $key,
            'journal' => $journal->toArray(),
            'members' => array_map(static fn (MemberData $member): array => $member->toArray(), $members),
            'knows' => ContractVersion::KNOWN_TYPES,
        ]);
    }

    /**
     * What the link is made with.
     */
    public function link(): NewHostLink
    {
        return new NewHostLink(
            $this->journal->safeName(),
            LinkSecret::digestOf($this->key),
            ChangeTypeFilter::of($this->knows),
        );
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
