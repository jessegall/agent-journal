<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Data\PageActionData;
use App\Http\Data\UserItemData;
use App\Http\Data\UsersData;
use App\Http\Support\JoinLink;
use App\Models\User;
use Override;

/**
 * Every user by name for the Users section, with what the owner who looks can do with each.
 *
 * @implements PageResolver<UsersData>
 */
final readonly class UsersDataResolver implements PageResolver
{
    public function __construct(private CurrentActor $current, private JoinLink $links) {}

    #[Override]
    public function resolve(): UsersData
    {
        $users = User::query()->orderBy('name')->orderBy('id')->get();

        return UsersData::from([
            'users' => array_values($users->map($this->itemOf(...))->all()),
            'addHref' => route('settings.users.store'),
        ]);
    }

    private function itemOf(User $user): UserItemData
    {
        return UserItemData::from([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $this->roleOf($user),
            'joinHref' => $this->joinHrefOf($user),
            'actions' => $this->isViewer($user) ? [] : [$this->changeRole($user), $this->delete($user)],
        ]);
    }

    /**
     * What the user is, in a few words.
     */
    private function roleOf(User $user): string
    {
        return match (true) {
            $this->isViewer($user) => __('core.pages.settings.users.role.you'),
            ! $user->hasJoined() => __('core.pages.settings.users.role.invited'),
            $user->is_owner => __('core.pages.settings.users.role.owner'),
            default => __('core.pages.settings.users.role.member'),
        };
    }

    /**
     * @return Option<string>
     */
    private function joinHrefOf(User $user): Option
    {
        return $user->hasJoined() ? new None() : new Some($this->links->to($user));
    }

    private function changeRole(User $user): PageActionData
    {
        $href = route('settings.users.role', ['user' => $user->id, 'owner' => $user->is_owner ? 0 : 1]);
        $label = $user->is_owner
            ? __('core.pages.settings.users.actions.make_member')
            : __('core.pages.settings.users.actions.make_owner');

        return PageActionData::post($label, $href);
    }

    private function delete(User $user): PageActionData
    {
        return PageActionData::post(__('core.page_action.delete'), route('settings.users.delete', $user->id))
            ->withConfirm(__('core.pages.settings.users.delete.confirm', ['name' => $user->name]))
            ->withConfirmLine(__('core.pages.settings.users.delete.line'))
            ->asDangerous();
    }

    private function isViewer(User $user): bool
    {
        return $this->current->actor()->actorId() === $user->actorId();
    }
}
