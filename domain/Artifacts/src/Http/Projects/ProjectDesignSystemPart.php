<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Projects;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Actions\ReaderActionAddress;
use Domain\Artifacts\Commands\ChooseProjectDesignSystem\ChooseProjectDesignSystemCommand;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Http\Data\SystemOptionData;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\DesignSystemChoosing;
use Domain\Artifacts\Support\SystemOptions;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectSelectData;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The design system of a project on its page, for who may change its settings.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class ProjectDesignSystemPart implements ProjectPagePart
{
    public function __construct(
        private CurrentActor $current,
        private DesignSystemChoosing $choosing,
        private SystemOptions $options,
    ) {}

    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $person = $this->current->actor();

        if (! $this->choosing->maySetProject($person, $projectId)) {
            return $page;
        }

        $scope = ArtifactSystemChoice::scopeOfProject($projectId);

        return $page->withChoice(ProjectSelectData::from([
            'key' => 'system',
            'label' => __('artifacts.choice.label'),
            'value' => $this->options->chosenIn($scope),
            'options' => array_map(
                static fn (SystemOptionData $option): array => [
                    'value' => $option->value,
                    'label' => $option->label,
                ],
                $this->options->for($person, __('artifacts.choice.as_journal')),
            ),
            'save' => ReaderActionAddress::of(ChooseProjectDesignSystemCommand::class, $projectId),
            'linkLabel' => __('artifacts.system.new'),
            'linkHref' => route('artifacts.design_systems.new'),
        ]));
    }

    #[Override]
    public function reloadSignals(): array
    {
        return [ArtifactEvent::class];
    }
}
