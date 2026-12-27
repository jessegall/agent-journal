<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Users;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use App\Http\Dialogs\ShortStepDialog;
use App\Models\User;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first step of adding a user: their name and email address.
 */
#[TypeScript]
#[Policy(User::class, Authorize::Create)]
#[StepComponent('pages/users/partials/AddUserStep')]
final class AddUserDialog extends ShortStepDialog
{
    /**
     * Where the name and the email address are sent.
     */
    #[Computed]
    public string $addHref {
        get => route('users.store');
    }

    /**
     * The step with the link of the user who was added.
     */
    #[Computed]
    public NextStepData $linkStep {
        get => NextStepData::opening(DialogReferenceData::to(UserAddedDialog::class));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.frontend.users.add');
    }
}
