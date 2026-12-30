<?php

declare(strict_types=1);

namespace App\Http\Layouts\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Setups\Dto\SetupPosition;
use App\Http\Pages\Setups\Data\ExtensionSetupFrameData;
use App\Http\Pages\Setups\Data\SetupActionData;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A step of an extension's setup, drawn inside the journal's frame. Its component stands outside the setups folder.
 */
abstract class ExtensionSetupStepPageLayout extends SetupStepPageLayout
{
    /**
     * The path, the count of steps and the word that leaves the setup for later.
     */
    #[Computed]
    public ClosureLazy|ExtensionSetupFrameData $frame {
        get => Lazy::closure($this->buildFrame(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function headerTitle(): string
    {
        $name = $this->position()->map(static fn (SetupPosition $found): string => $found->setup->title);

        return __('core.pages.setups.extension.title', ['name' => $name->getOrElse('')]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * Next, or Done on the last step, which goes to the step after; a step that sends a form names its own button.
     */
    #[Override]
    protected function primary(): Option
    {
        $isLast = $this->position()
            ->filter(static fn (SetupPosition $found): bool => $found->stage === $found->setup->stageCount())
            ->isDefined();

        $label = $isLast
            ? __('core.pages.setups.extension.done')
            : __('core.pages.setups.extension.next');

        return new Some(SetupActionData::from([
            'label' => $label,
            'href' => $this->stageAfter(),
        ]));
    }

    /**
     * The frame around the step of the extension's setup.
     */
    private function buildFrame(): ExtensionSetupFrameData
    {
        $stepWord = $this->position()->map(static fn (SetupPosition $found): string => __(
            'core.pages.setups.extension.step',
            [
                'stage' => $found->stage,
                'count' => $found->setup->stageCount(),
            ],
        ));

        return ExtensionSetupFrameData::from([
            'pathLabel' => __('core.engine.settings.group.extensions.label'),
            'pathHref' => route('settings.extensions'),
            'here' => __('core.pages.setups.extension.here'),
            'stepWord' => $stepWord->getOrElse(''),
            'laterLabel' => __('core.pages.setups.extension.later'),
        ]);
    }
}
