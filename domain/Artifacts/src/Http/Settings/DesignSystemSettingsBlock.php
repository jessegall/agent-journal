<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Pages\Contracts\DomainSettingsBlock;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Http\Data\SystemChoiceData;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\DesignSystemService;
use Domain\Artifacts\Support\SystemOptions;
use Override;

/**
 * The design system of the journal, above the settings of artifacts, for who may choose it.
 */
final readonly class DesignSystemSettingsBlock implements DomainSettingsBlock
{
    public function __construct(
        private CurrentActor $current,
        private DesignSystemService $choosing,
        private SystemOptions $options,
    ) {}

    #[Override]
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/settings/JournalDesignSystem');
    }

    #[Override]
    public function content(): Option
    {
        $person = $this->current->actor();

        if (! $this->choosing->maySetJournal($person)) {
            return new None();
        }

        return new Some(SystemChoiceData::from([
            'value' => $this->options->chosenIn(ArtifactSystemChoice::JOURNAL),
            'options' => $this->options->for($person, __('artifacts.choice.none')),
            'save' => ReaderActionAddress::withoutRecord(ChooseJournalDesignSystemCommand::class),
            'newHref' => route('artifacts.design_systems.new'),
        ]));
    }

    #[Override]
    public function reloadSignals(): array
    {
        return [ArtifactEvent::class];
    }
}
