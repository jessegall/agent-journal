<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\CommandData;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * What one journal of a link sends the other, in a request and in its response alike: who takes part there, how far it
 * is with the changes of the other and what changed there itself.
 */
final class ExchangeData extends CommandData
{
    /**
     * @param  JournalNameData  $journal
     * @param  list<MemberData>  $members
     * @param  list<int>  $speaks
     * @param  list<mixed>  $knows  the kinds of change it understands
     * @param  int  $received  the number of the newest change it has of the other
     * @param  list<ChangeData>  $changes
     * @param  bool  $hasMore  whether there are more changes, so the other exchanges again at once
     */
    public function __construct(
        public readonly JournalNameData $journal,
        #[Min(1), Max(20)]
        #[DataCollectionOf(MemberData::class)]
        public readonly array $members,
        public readonly array $speaks = [],
        public readonly array $knows = [],
        #[Min(0)]
        public readonly int $received = 0,
        #[Max(20)]
        #[DataCollectionOf(ChangeData::class)]
        public readonly array $changes = [],
        #[MapName('more')]
        public readonly bool $hasMore = false,
    ) {}

    /**
     * Who takes part from there.
     *
     * @return list<NewRemoteMember>
     */
    public function remoteMembers(): array
    {
        return array_map(static fn (MemberData $member): NewRemoteMember => $member->remoteMember(), $this->members);
    }

    /**
     * Its changes after the number, in their order.
     *
     * @param  int  $number
     * @return list<ChangeData>
     */
    public function changesAfter(int $number): array
    {
        $new = array_filter($this->changes, static fn (ChangeData $change): bool => $change->number > $number);

        usort($new, static fn (ChangeData $one, ChangeData $other): int => $one->number <=> $other->number);

        return $new;
    }

    /**
     * The same, without its changes, for a line of which only the files did not come through.
     */
    public function withoutChanges(): self
    {
        return clone ($this, [
            'changes' => [],
            'hasMore' => true,
        ]);
    }

    /**
     * The number of its newest change; 0 without any.
     */
    public function newestNumber(): int
    {
        return array_reduce(
            $this->changes,
            static fn (int $newest, ChangeData $change): int => max($newest, $change->number),
            0,
        );
    }
}
