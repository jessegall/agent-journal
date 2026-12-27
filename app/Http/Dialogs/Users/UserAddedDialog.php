<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Users;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\StepComponent;
use App\Http\Data\UserItemData;
use App\Http\Dialogs\ShortStepDialog;
use App\Http\Pages\Users\UserItemReader;
use App\Http\Requests\DialogRequest;
use App\Models\User;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last step of adding a user: the link to send them.
 */
#[TypeScript]
#[Policy(User::class, Authorize::Update)]
#[StepComponent('pages/users/partials/UserAddedStep')]
final class UserAddedDialog extends ShortStepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(UserItemReader::class)]
    public UserItemReader $items;

    /**
     * The user who was added.
     */
    #[Computed]
    public ClosureLazy|UserItemData $user {
        get => Lazy::closure($this->added(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.frontend.users.send_link', ['name' => $this->added()->firstName]);
    }

    /**
     * The user the dialog is opened for, as the list shows them.
     */
    private function added(): UserItemData
    {
        $user = User::query()->findOrFail($this->request->recordId());

        return $this->items->itemOf($user);
    }
}
