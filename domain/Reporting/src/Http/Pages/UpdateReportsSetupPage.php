<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Setups\Data\SetupActionData;
use Domain\Reporting\Http\Pages\Data\ReporterSwitchData;
use Domain\Reporting\Http\Pages\Resolvers\ReporterSwitchResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The update reports setup: what the reporter does, a switch that turns it on, and the button that finishes.
 */
#[TypeScript]
final class UpdateReportsSetupPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'reporting/UpdateReportsSetup';

    public string $newLabel;

    public string $onLine;

    public string $turnOnLabel;

    public function __construct(
        #[Resolver(ReporterSwitchResolver::class)]
        public readonly ReporterSwitchData $reporter,
    ) {
        $this->newLabel = 'New in this update';
        $this->onLine = 'Update reports are on. You can change how often they come in Settings.';
        $this->turnOnLabel = 'Turn on update reports';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Update reports';
    }

    protected function line(): string
    {
        return 'Every few hours an agent reads what changed in your journal and files a report: what happened, '
            .'what should improve and where, and what an agent did not seem to understand. Home tells you when one '
            .'is ready.';
    }

    /**
     * Finishing is the page's own post, so the button makes no choice.
     */
    protected function primary(): SetupActionData
    {
        return new SetupActionData('Finish setup', null);
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
