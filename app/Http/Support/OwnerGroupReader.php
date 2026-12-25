<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Journal;
use App\Engine\Domains\RecordTally;
use App\Http\Dto\OwnerGroup;
use App\Http\Pages\Contracts\OwnerGroupSource;
use App\Models\User;

/**
 * Finds the group the records of each owner stand under: the users together, what nobody has together, and the others as
 * the enabled domains say, such as under the chat they work in.
 */
final readonly class OwnerGroupReader
{
    /**
     * The key of the records nobody has, which no owner's id can be.
     */
    public const string NOBODY = 'nobody';

    public function __construct(private Journal $journal) {}

    /**
     * The group of each owner, by its id.
     *
     * @param  list<string>  $ownerIds  with the key of nobody for records without an owner
     * @return array<string, OwnerGroup>
     */
    public function groupsOf(array $ownerIds): array
    {
        $groups = in_array(self::NOBODY, $ownerIds, true) ? [self::NOBODY => OwnerGroup::unassigned()] : [];
        $userIds = User::query()->whereKey($ownerIds)->pluck('id')->map(strval(...))->all();
        $left = array_values(array_diff($ownerIds, $userIds, [self::NOBODY]));

        $groups += array_fill_keys($userIds, OwnerGroup::ofUsers());

        foreach ($this->journal->extensions()->implementing(OwnerGroupSource::class)->make() as $source) {
            $groups += $source->groupsOf($left);
        }

        return $groups + array_fill_keys($left, OwnerGroup::ofOthers());
    }

    /**
     * Whose the counted records are; the key of nobody for records nobody has.
     */
    public static function ownerOf(RecordTally $tally): string
    {
        return $tally->values[count($tally->values) - 1] ?? self::NOBODY;
    }
}
