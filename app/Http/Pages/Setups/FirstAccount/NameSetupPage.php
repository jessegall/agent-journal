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
 * The first account's first stage: the first and last name of the user setting up the journal.
 */
#[TypeScript]
final class NameSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(Request::class)]
    public Request $request;

    public string $firstNameLabel = 'First name';

    public string $lastNameLabel = 'Last name';

    /**
     * The first name given before, when the user comes back to this step.
     */
    #[Computed]
    public string $firstName {
        get => $this->draft()->firstName;
    }

    /**
     * The last name given before.
     */
    #[Computed]
    public string $lastName {
        get => $this->draft()->lastName;
    }

    /**
     * Where Back goes: the welcome.
     */
    #[Computed]
    public string $backHref {
        get => route('setup');
    }

    /**
     * Where the name is sent.
     */
    #[Computed]
    public string $saveHref {
        get => route('setup.name.store');
    }

    /**
     * The step under the app's setup pages.
     */
    public function component(): string
    {
        return 'setups/Name';
    }

    protected function title(): string
    {
        return 'Hi, who are you?';
    }

    protected function line(): string
    {
        return 'What should we call you?';
    }

    protected function stage(): Option
    {
        return new Some(1);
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
