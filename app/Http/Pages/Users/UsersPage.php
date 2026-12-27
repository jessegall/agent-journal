<?php

declare(strict_types=1);

namespace App\Http\Pages\Users;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\UsersData;
use App\Http\Dialogs\Users\AddUserDialog;
use App\Http\Dialogs\Users\UserAddedDialog;
use App\Http\Middleware\OwnerGuard;
use App\Http\Pages\PageObject;
use App\Http\Requests\UserIndexRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who can sign in to the journal, for an owner to add, change and delete; not found for anyone else.
 */
#[TypeScript]
#[Route('/users', 'users.index', ['auth', OwnerGuard::class])]
#[PageRequest(UserIndexRequest::class)]
#[Dialog(AddUserDialog::class, UserAddedDialog::class)]
final class UsersPage extends PageObject implements Screen
{
    #[DataResolver(UsersDataResolver::class)]
    public ClosureLazy|UsersData $users;

    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    #[Override]
    public function component(): string
    {
        return 'users/Index';
    }

    #[Override]
    public function title(): string
    {
        return __('core.pages.users.title');
    }
}
