<?php

declare(strict_types=1);

namespace App\Http\Layouts\Setups;

use App\Http\Pages\Setups\Data\SetupHeaderData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use Spatie\LaravelData\Attributes\Computed;

/**
 * A page in the setup frame that no setup run holds, because no one may have signed in yet: the first account's steps
 * and sign-in. It sends its own bar, the setup's name and the stage dots, beside the frame's configuration.
 */
abstract class AccountSetupPageLayout extends SetupPageLayout
{
    /**
     * The stage dots of the journal's setup: the account's four steps, then connecting a project and what follows it.
     */
    private const int STAGE_COUNT = 6;

    #[Computed]
    public SetupHeaderData $header {
        get => $this->header ??= new SetupHeaderData($this->setupTitle(), $this->stage(), self::STAGE_COUNT);
    }

    #[Computed]
    public SetupStepLayoutData $layout {
        get => $this->layout ??= $this->layoutOf();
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
