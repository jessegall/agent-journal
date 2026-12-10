<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Login;

use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;

/**
 * The step of signing in that asks for a second code, on an account with two-step sign-in: the code's label, the way
 * to the other kind of code, and the refusal of a code that did not work.
 *
 * @deprecated
 */
abstract class CodeChallengePageLayout extends AccountSetupPageLayout
{
    /**
     * The refusal of a code that did not work.
     */
    public const string REFUSED_CODE = "That code didn't work. Please try again.";

    public string $codeLabel;

    public string $switchLabel;

    public string $refusedCode;

    public function __construct()
    {
        $this->codeLabel = $this->label();
        $this->switchLabel = $this->switchTo();
        $this->refusedCode = self::REFUSED_CODE;
    }

    /**
     * The label of the code field.
     */
    abstract protected function label(): string;

    /**
     * The label of the way to the other kind of code.
     */
    abstract protected function switchTo(): string;

    protected function setupTitle(): string
    {
        return 'Your journal';
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Sign in');
    }

    protected function tabTitle(): string
    {
        return 'Sign in';
    }
}
