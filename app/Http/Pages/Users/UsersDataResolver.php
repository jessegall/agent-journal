<?php

declare(strict_types=1);

namespace App\Http\Pages\Users;

use App\Engine\Actors\UserBelongingsReader;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\UserItemData;
use App\Http\Data\UsersData;
use App\Http\Dialogs\Users\AddUserDialog;
use App\Http\Pages\Contracts\PageResolver;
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
        private UserBelongingsReader $belongings,
        private UserItemReader $items,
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
            'users' => $users->map(fn (User $user): UserItemData => $this->items->itemOf(
                $user,
                Option::fromArraysValue($belongings, $user->id),
            ))->values()->all(),
            'addDialog' => DialogReferenceData::to(AddUserDialog::class),
        ]);
    }
}
