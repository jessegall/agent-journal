<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\FirstAccountDraftData;
use App\Http\Pages\Setups\Data\SetupActionData;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's second stage: the email the user signs in with.
 */
#[TypeScript]
final class EmailSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(Request::class)]
    public Request $request;

    public string $emailLabel = 'Email';

    /**
     * The email given before, when the user comes back to this step.
     */
    #[Computed]
    public string $email {
        get => $this->draft()->email;
    }

    /**
     * Where Back goes: the name step.
     */
    #[Computed]
    public string $backHref {
        get => route('setup.name');
    }

    /**
     * Where the email is sent.
     */
    #[Computed]
    public string $saveHref {
        get => route('setup.email.store');
    }

    /**
     * The step under the app's setup pages.
     */
    public function component(): string
    {
        return 'setups/Email';
    }

    protected function title(): string
    {
        return "Nice to meet you, {$this->draft()->firstName}";
    }

    protected function line(): string
    {
        return "What's your email address? You'll use it to sign in.";
    }

    protected function stage(): Option
    {
        return new Some(2);
    }

    protected function back(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Back']));
    }

    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Continue']));
    }

    // ----------[ Internals ]----------

    /**
     * What the setup has been given so far.
     */
    private function draft(): FirstAccountDraftData
    {
        return FirstAccountDraftData::fromSession($this->request->session());
    }
}
