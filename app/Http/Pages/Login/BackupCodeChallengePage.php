<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in step of a user with two-step sign-in on who has no phone at hand: one of the saved backup codes.
 */
#[TypeScript]
#[Route('/login/backup-code', 'login.backup-code', ['guest'])]
final class BackupCodeChallengePage extends SetupStepPageLayout
{
    #[Computed]
    public string $codeLabel {
        get => __('core.pages.login.backup_code_challenge.code_label');
    }

    #[Computed]
    public string $switchLabel {
        get => __('core.pages.login.backup_code_challenge.switch_label');
    }

    #[Computed]
    public string $checkingLabel {
        get => __('core.pages.login.backup_code_challenge.checking_label');
    }

    /**
     * The field the code is sent in.
     */
    public string $codeField = 'recovery_code';

    /**
     * Where the code is sent.
     */
    #[Computed]
    public string $confirmHref {
        get => route('login.code.store');
    }

    /**
     * Where the other way of giving a code is.
     */
    #[Computed]
    public string $switchHref {
        get => route('login.code');
    }

    #[Override]
    public function component(): string
    {
        return 'login/CodeChallenge';
    }

    #[Override]
    protected function headerTitle(): string
    {
        return __('core.pages.login.backup_code_challenge.header_title');
    }

    #[Override]
    public function title(): string
    {
        return __('core.pages.login.backup_code_challenge.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('core.pages.login.backup_code_challenge.line');
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('core.pages.login.backup_code_challenge.primary.label')]));
    }
}
