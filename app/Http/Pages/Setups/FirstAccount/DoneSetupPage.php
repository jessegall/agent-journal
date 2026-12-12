<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Models\User;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's last step: the account exists, and the user goes on to connect a project.
 */
#[TypeScript]
final class DoneSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * Where Connect a project goes.
     */
    #[Computed]
    public string $nextHref {
        get => route('setup.accounts');
    }

    /**
     * The step under the app's setup pages.
     */
    public function component(): string
    {
        return 'setups/Done';
    }

    protected function title(): string
    {
        return "You're all set, {$this->firstName()}";
    }

    protected function line(): string
    {
        return 'Next, connect a project to start working.';
    }

    protected function primary(): Option
    {
        return new Some(new SetupActionData('Connect a project'));
    }

    protected function isCentred(): bool
    {
        return true;
    }

    // ----------[ Internals ]----------

    /**
     * The first name of the user who set up the journal.
     */
    private function firstName(): string
    {
        $user = User::query()->findOrFail($this->current->actor()->getKey());

        return $user->first_name;
    }
}
