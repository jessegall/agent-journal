<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Settings\Data\IntegerChoiceOptionData;
use Domain\Reporting\Http\Pages\Data\ReporterSwitchData;
use Domain\Reporting\Http\Pages\Resolvers\ReporterSwitchResolver;
use Domain\Reporting\Settings\ReporterSettings;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The update reports setup: what the reporter does, a switch that turns it on or off, how often it reports, and the
 * button that finishes.
 */
#[TypeScript]
final class UpdateReportsSetupPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'reporting/UpdateReportsSetup';

    public ListPageItemData $switchItem;

    public ListPageItemData $intervalItem;

    /**
     * @var list<IntegerChoiceOptionData>
     */
    #[DataCollectionOf(IntegerChoiceOptionData::class)]
    public array $intervalOptions;

    public function __construct(
        #[Resolver(ReporterSwitchResolver::class)]
        public readonly ReporterSwitchData $reporter,
    ) {
        $switchLine = $reporter->isOn ? 'On. A report is filed every few hours.' : 'Off. No reports are filed.';

        $this->switchItem = ListPageItemData::from([
            'key' => 'update-reports',
            'label' => 'Update reports',
            'line' => $switchLine,
        ]);

        $this->intervalItem = ListPageItemData::from(['key' => 'interval', 'label' => 'How often']);
        $intervals = array_keys(ReporterSettings::INTERVALS);
        $this->intervalOptions = array_map($this->intervalOptionOf(...), $intervals);
    }

    private function intervalOptionOf(int $hours): IntegerChoiceOptionData
    {
        return IntegerChoiceOptionData::from(['value' => $hours, 'label' => ReporterSettings::INTERVALS[$hours]]);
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
