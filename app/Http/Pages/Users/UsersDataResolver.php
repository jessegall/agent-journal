<?php

declare(strict_types=1);

namespace App\Http\Pages\Users;

use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserBelongingsReader;
use App\Engine\Options\Option;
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
    public function __construct(
        private CurrentActor $current,
        private JoinLink $links,
        private UserBelongingsReader $belongings,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): UsersData
    {
        $users = User::query()->orderBy('name')->orderBy('id')->get();
        $belongings = $this->belongings->linesOf(array_values($users->modelKeys()));

        return UsersData::from([
            'users' => $users->map(fn (User $user): UserItemData => $this->itemOf(
                $user,
                Option::fromArraysValue($belongings, $user->id),
            ))->values()->all(),
            'addHref' => route('users.store'),
        ]);
    }

    /**
     * The user as the list shows them, with the actions on anyone but the viewer.
     *
     * @param  User  $user
     * @param  Option<string>  $belongings
     * @return UserItemData
     */
    private function itemOf(User $user, Option $belongings): UserItemData
    {
        $isOther = ! $this->isViewer($user);

        return UserItemData::builder()
            ->id($user->id)
            ->name($user->name)
            ->email($user->email)
            ->firstName($user->first_name ?: $user->name)
            ->role(self::roleOf($user))
            ->isYou(! $isOther)
            ->joinedOn(Option::fromValue($user->joined_at?->isoFormat('D MMMM YYYY')))
            ->belongings($belongings)
            ->joinHref($this->joinHrefOf($user))
            ->changeRole(Option::when($isOther, fn () => $this->changeRole($user)))
            ->delete(Option::when($isOther, fn () => $this->delete($user, $belongings)))
            ->build();
    }

    /**
     * What the user is.
     */
    private static function roleOf(User $user): string
    {
        if ($user->is_owner) {
            return __('core.pages.users.role.owner');
        }

        return __('core.pages.users.role.member');
    }

    /**
     * The address at which the user joins; none once they did.
     *
     * @param  User  $user
     * @return Option<string>
     */
    private function joinHrefOf(User $user): Option
    {
        return Option::when(! $user->hasJoined(), fn () => $this->links->to($user));
    }

    /**
     * The action that makes a member an owner, or an owner a member.
     *
     * @param  User  $user
     * @return PageActionData
     */
    private function changeRole(User $user): PageActionData
    {
        $href = route('users.role', [
            'user' => $user->id,
            'owner' => $user->is_owner ? 0 : 1,
        ]);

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

        return PageActionData::post(__('core.frontend.words.delete'), route('users.delete', $user->id))
            ->withConfirm(__('core.pages.users.delete.confirm', ['name' => $user->name]))
            ->withConfirmLine($line)
            ->asDangerous()
            ->removing((string) $user->id);
    }

    /**
     * Whether the user is the one looking at the page.
     *
     * @param  User  $user
     * @return bool
     */
    private function isViewer(User $user): bool
    {
        return $this->current->actor()->actorId() === $user->actorId();
    }
}
