<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages;

use App\Http\Attributes\ResolvedBy;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Settings\Data\IntegerChoiceOptionData;
use Domain\Reporting\Http\Pages\Data\ReporterSwitchData;
use Domain\Reporting\Http\Pages\Resolvers\ReporterSwitchDataResolver;
use Domain\Reporting\Http\Pages\Resolvers\SwitchItemDataResolver;
use Domain\Reporting\Settings\ReporterConfiguration;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The update reports setup: what the reporter does, a switch that turns it on or off, how often it reports, and the
 * button that finishes.
 */
#[TypeScript]
final class UpdateReportsSetupPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'reporting/UpdateReportsSetup';

    #[ResolvedBy(SwitchItemDataResolver::class)]
    public ClosureLazy|ListPageItemData $switchItem;

    public ClosureLazy|ListPageItemData $intervalItem;

    /**
     * @var ClosureLazy|list<IntegerChoiceOptionData>
     */
    #[DataCollectionOf(IntegerChoiceOptionData::class)]
    public ClosureLazy|array $intervalOptions;

    public function __construct(
        #[ResolvedBy(ReporterSwitchDataResolver::class)]
        public readonly ClosureLazy|ReporterSwitchData $reporter,
    ) {
        $this->intervalItem = Lazy::closure($this->intervalItemData(...));
        $this->intervalOptions = Lazy::closure($this->intervalOptionList(...));
    }

    private function intervalItemData(): ListPageItemData
    {
        return ListPageItemData::from(['key' => 'interval', 'label' => 'How often']);
    }

    /**
     * @return list<IntegerChoiceOptionData>
     */
    private function intervalOptionList(): array
    {
        $intervals = array_keys(ReporterConfiguration::INTERVALS);

        return array_map($this->intervalOptionOf(...), $intervals);
    }

    private function intervalOptionOf(int $hours): IntegerChoiceOptionData
    {
        return IntegerChoiceOptionData::from(['value' => $hours, 'label' => ReporterConfiguration::INTERVALS[$hours]]);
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
        return new SetupActionData('Finish setup');
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
