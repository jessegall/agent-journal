<?php

declare(strict_types=1);

namespace Domain\Reporting\Setups;

use App\Setups\Contracts\SetupProvider;
use App\Setups\Dtos\Support\Setup;
use App\Setups\Dtos\Support\SetupStep;
use Domain\Reporting\Http\Pages\UpdateReportsSetupPage;

/**
 * The setup that explains update reports and offers to turn the reporter on, in one step.
 *
 * @deprecated
 */
final readonly class UpdateReportsSetup implements SetupProvider
{
    public const string KEY = 'reporting.update-reports';

    public function declare(): Setup
    {
        return new Setup(self::KEY, 'Update reports', [SetupStep::last('about', UpdateReportsSetupPage::class)]);
    }
}
