<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Dto\Audience;
use App\Enums\Icon;
use App\Http\Data\ListLandingData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Menus\RecordMenu;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Data\ArtifactListItemData;
use Domain\Artifacts\Http\Filters\ArtifactListFilter;
use Domain\Artifacts\Http\Requests\ArtifactIndexRequest;
use Domain\Artifacts\Http\Resolvers\ArtifactReader;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\DesignSystemsInForce;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The artifacts the viewer may read, the last changed first.
 *
 * @extends ListPageLayout<Artifact>
 */
#[TypeScript]
#[PageRequest(ArtifactIndexRequest::class)]
#[Route('/artifacts', 'artifacts.index', ['auth'])]
final class ArtifactsIndexPage extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    #[Hidden, FromContainer(DesignSystemsInForce::class)]
    public DesignSystemsInForce $systems;

    #[Hidden, FromContainer(ArtifactReader::class)]
    public ArtifactReader $reader;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'artifacts/Index';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('artifacts.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(Artifact::query()->visibleTo($this->viewer->actor())->latest('updated_at')->latest('id'));
    }

    /**
     * An artifact stays with whoever made it.
     */
    #[Override]
    protected function hasTransfers(): bool
    {
        return false;
    }

    /**
     * Nothing changes the landing page, as there is none.
     */
    #[Override]
    protected function landingReloadSignals(): array
    {
        return [];
    }

    /**
     * Those of the chosen group and the viewer, who finds an artifact once it is shared with them.
     */
    #[Override]
    protected function shareAudiences(): array
    {
        return [...parent::shareAudiences(), Audience::ofActor($this->viewer->actor()->actorId())];
    }

    /**
     * The artifacts of everybody stand in one list, with who made each in a column.
     */
    #[Override]
    protected function isGroupedByOwner(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): Option
    {
        return new Some(ArtifactListFilter::class);
    }

    /**
     * {@inheritDoc}
     *
     * @param  list<Artifact>  $records
     * @return list<ArtifactListItemData>
     */
    #[Override]
    protected function itemsOf(array $records): array
    {
        $keys = array_merge(...array_map(self::projectKeysOf(...), $records));
        $projects = $this->systems->projectNames($keys);
        $makers = $this->reader->makersOf(new Collection($records));

        return array_map(
            fn (Artifact $artifact): ArtifactListItemData => $this->rowOf($artifact, $makers, $projects),
            $records,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Layers, __('artifacts.empty_notice.title'), __('artifacts.empty_notice.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function hasCards(): bool
    {
        return false;
    }

    /**
     * No landing page: the list takes the whole width, as an artifact opens on a page of its own.
     *
     * @return Option<ListLandingData>
     */
    #[Override]
    protected function landing(): Option
    {
        return new None();
    }

    /**
     * A person brings in a design system from here; an agent makes designs and reports.
     */
    #[Override]
    protected function actions(): PageActionSetData
    {
        $href = route('artifacts.design_systems.new');

        return PageActionSetData::withPrimary(PageActionData::visit(__('artifacts.system.new'), $href));
    }

    /**
     * The line on what bringing in a design system does.
     */
    #[Override]
    protected function wayLine(): string
    {
        return __('artifacts.system.way');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('artifacts.index');
    }

    /**
     * The key of the project the artifact was made for, if it was made for one.
     *
     * @param  Artifact  $artifact
     * @return list<string>
     */
    private static function projectKeysOf(Artifact $artifact): array
    {
        return $artifact->project_key->map(static fn (string $key): array => [$key])->getOrElse([]);
    }

    /**
     * @param  Artifact  $artifact
     * @param  array<string, string>  $makers
     * @param  array<string, string>  $projects
     * @return ArtifactListItemData
     */
    private function rowOf(Artifact $artifact, array $makers, array $projects): ArtifactListItemData
    {
        $key = Option::fromValue($artifact->project_key->getOrElse(null));

        return new ArtifactListItemData(
            $artifact->id,
            $artifact->title,
            Option::fromValue($artifact->summary->getOrElse(null)),
            Icon::Layers,
            Option::fromValue(route('artifacts.show', $artifact->id)),
            RecordMenu::referenceOf($artifact),
            $artifact->type->label(),
            $makers[$artifact->actor_id],
            $key->flatMap(static fn (string $found): Option => Option::fromValue($projects[$found] ?? null)),
            $artifact->updated_at,
        );
    }
}
