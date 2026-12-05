<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use Domain\Reporting\Http\Pages\Data\ReporterSwitchData;
use Domain\Reporting\Http\Pages\Resolvers\ReporterSwitchResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The update reports setup: what the reporter does, a switch that turns it on, and the button that finishes.
 */
#[TypeScript]
final class UpdateReportsSetupPage extends PageObject
{
    public const string COMPONENT = 'reporting/UpdateReportsSetup';

    public string $title;

    public string $line;

    public string $onLine;

    public string $turnOnLabel;

    public string $finishLabel;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
        #[Resolver(ReporterSwitchResolver::class)]
        public readonly ReporterSwitchData $reporter,
    ) {
        $this->title = 'Update reports';

        $this->line = 'Every few hours an agent reads what changed in your journal and files a report: what happened, '
            .'what should improve and where, and what an agent did not seem to understand. Home tells you when one '
            .'is ready.';

        $this->onLine = 'Update reports are on. You can change how often they come in Settings.';
        $this->turnOnLabel = 'Turn on update reports';
        $this->finishLabel = 'Finish setup';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title;
    }
}
