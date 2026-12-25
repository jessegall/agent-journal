<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Journal;
use App\Engine\Domains\RecordTally;
use App\Enums\Icon;
use App\Http\Dto\OwnerGroup;
use App\Http\Dto\OwnerGroupAgent;
use App\Http\Enums\OwnerGroupRank;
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
    public const string NOBODY = '';

    public function __construct(private Journal $journal) {}

    /**
     * The group of each owner, by its id.
     *
     * @param  list<string>  $ownerIds  with the key of nobody for records without an owner
     * @return array<string, OwnerGroup>
     */
    public function groupsOf(array $ownerIds): array
    {
        $groups = in_array(self::NOBODY, $ownerIds, true) ? [self::NOBODY => self::unassigned()] : [];
        $userIds = User::query()->whereKey($ownerIds)->pluck('id')->map(strval(...))->all();
        $left = array_values(array_diff($ownerIds, $userIds, [self::NOBODY]));

        $groups += array_fill_keys($userIds, self::ofUsers());

        foreach ($this->journal->extensions()->implementing(OwnerGroupSource::class)->make() as $source) {
            $groups += $source->groupsOf($left);
        }

        return $groups + array_fill_keys($left, self::ofOthers());
    }

    /**
     * Whose the counted records are; the key of nobody for records nobody has.
     */
    public static function ownerOf(RecordTally $tally): string
    {
        return $tally->values[count($tally->values) - 1] ?? self::NOBODY;
    }

    /**
     * What others shared with the agent, each record naming where it comes from.
     */
    public static function sharedWith(OwnerGroupAgent $agent): OwnerGroup
    {
        return new OwnerGroup(
            'shared',
            __('core.list.shared_with.one', ['name' => $agent->name]),
            OwnerGroupRank::Shared,
            Icon::Invite,
        );
    }

    /**
     * What nobody has yet.
     */
    private static function unassigned(): OwnerGroup
    {
        return new OwnerGroup(
            'unassigned',
            __('core.list.owner_groups.unassigned'),
            OwnerGroupRank::Unassigned,
            Icon::Unassigned,
        );
    }

    /**
     * What users have, each record naming its own.
     */
    private static function ofUsers(): OwnerGroup
    {
        return new OwnerGroup('users', __('core.list.owner_groups.users'), OwnerGroupRank::Users, Icon::User);
    }

    /**
     * What belongs to owners no domain knows.
     */
    private static function ofOthers(): OwnerGroup
    {
        return new OwnerGroup(
            'others',
            __('core.list.owner_groups.others'),
            OwnerGroupRank::WithoutChat,
            Icon::Agents,
        );
    }
}
