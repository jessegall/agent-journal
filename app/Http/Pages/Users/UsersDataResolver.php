<?php

declare(strict_types=1);

namespace App\Http\Pages\Users;

use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserBelongingsReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Data\UserItemData;
use App\Http\Data\UsersData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\JoinLink;
use App\Models\User;
use Override;

/**
 * Every user by name for the Users page, with what the owner who looks can do with each.
 *
 * @implements PageResolver<UsersData>
 */
final readonly class UsersDataResolver implements PageResolver
{
    public function __construct(private CurrentActor $current, private JoinLink $links, private UserBelongingsReader $belongings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): UsersData
    {
        $users = User::query()->orderBy('name')->orderBy('id')->get();
        $belongings = $this->belongings->linesOf(array_values($users->modelKeys()));

        return UsersData::from([
            'users' => array_values($users->map(fn (User $user): UserItemData => $this->itemOf(
                $user,
                Option::fromArraysValue($belongings, $user->id),
            ))->all()),
            'addHref' => route('users.store'),
        ]);
    }

    /**
     * @param  User  $user
     * @param  Option<string>  $belongings
     * @return UserItemData
     */
    private function itemOf(User $user, Option $belongings): UserItemData
    {
        $isOther = ! $this->isViewer($user);

        return UserItemData::from([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'firstName' => $user->first_name ?: $user->name,
            'role' => self::roleOf($user),
            'isYou' => ! $isOther,
            'joinedOn' => Option::fromValue($user->joined_at?->isoFormat('D MMMM YYYY')),
            'belongings' => $belongings,
            'joinHref' => $this->joinHrefOf($user),
            'changeRole' => $isOther ? new Some($this->changeRole($user)) : new None(),
            'delete' => $isOther ? new Some($this->delete($user, $belongings)) : new None(),
        ]);
    }

    /**
     * What the user is.
     */
    private static function roleOf(User $user): string
    {
        return $user->is_owner
            ? __('core.pages.users.role.owner')
            : __('core.pages.users.role.member');
    }

    /**
     * @param  User  $user
     * @return Option<string>
     */
    private function joinHrefOf(User $user): Option
    {
        return $user->hasJoined() ? new None() : new Some($this->links->to($user));
    }

    /**
     * @return PageActionData
     */
    private function changeRole(User $user): PageActionData
    {
        $href = route('users.role', ['user' => $user->id, 'owner' => $user->is_owner ? 0 : 1]);
        $label = $user->is_owner
            ? __('core.pages.users.actions.make_member')
            : __('core.pages.users.actions.make_owner');

        return PageActionData::post($label, $href);
    }

    /**
     * The action that deletes the user, which names what goes to the owner.
     *
     * @param  User  $user
     * @param  Option<string>  $belongings
     * @return PageActionData
     */
    private function delete(User $user, Option $belongings): PageActionData
    {
        $line = $belongings
            ->map(static fn (string $has): string => __('core.pages.users.delete.line_with', ['has' => $has]))
            ->getOrElse(__('core.pages.users.delete.line'));

        return PageActionData::post(__('core.page_action.delete'), route('users.delete', $user->id))
            ->withConfirm(__('core.pages.users.delete.confirm', ['name' => $user->name]))
            ->withConfirmLine($line)
            ->asDangerous();
    }

    /**
     * @return bool
     */
    private function isViewer(User $user): bool
    {
        return $this->current->actor()->actorId() === $user->actorId();
    }
}
