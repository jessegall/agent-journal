<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Setups;

use App\Deprecated\Http\Pages\Setups\Data\SetupHeaderData;
use App\Deprecated\Http\Pages\Setups\Data\SetupStepLayoutData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use App\Deprecated\Http\Layouts\Setups\SetupPageLayout;

/**
 * A page in the setup frame that no setup run holds, because no one may have signed in yet: the first account's steps
 * and sign-in. It sends its own bar, the setup's name and the stage dots, beside the frame's configuration.
 *
 * @deprecated
 */
abstract class AccountSetupPageLayout extends SetupPageLayout
{
    /**
     * The stage dots of the journal's setup: the account's four steps, then connecting a project and what follows it.
     */
    private const int STAGE_COUNT = 6;

    #[Computed]
    public ClosureLazy|SetupHeaderData $header {
        get => Lazy::closure($this->headerOf(...));
    }

    #[Computed]
    public ClosureLazy|SetupStepLayoutData $layout {
        get => Lazy::closure($this->layoutOf(...));
    }

    /**
     * The bar above the step: the setup's name and how far along it is.
     */
    private function headerOf(): SetupHeaderData
    {
        return new SetupHeaderData($this->setupTitle(), $this->stage(), self::STAGE_COUNT);
    }

    /**
     * The name in the bar.
     */
    protected function setupTitle(): string
    {
        return 'Journal setup';
    }

    /**
     * The page's stage dot, counted from 1; none on a page outside the stages, which shows no dots.
     */
    protected function stage(): int|null
    {
        return null;
    }
}
