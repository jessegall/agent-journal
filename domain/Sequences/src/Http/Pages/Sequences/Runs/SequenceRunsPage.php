<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Runs;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Deprecated\Actors\Exceptions\InvalidActorText;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageLinkData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use App\Deprecated\Resolvers\Actors\ActorNameResolver;
use App\Deprecated\Support\ActorNameRegistry;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\FollowerRunQueryResolver;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\SequenceFollowerResolver;
use Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers\SequenceRunDataResolver;
use Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers\SequenceRunItemDataResolver;
use Domain\Sequences\Http\Requests\SequenceRunsRequest;
use Domain\Sequences\Http\View\SequenceRunItem;
use Domain\Sequences\Http\View\SequenceViewList;
use Domain\Sequences\Models\SequenceRun;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Runs page: the runs one follower follows, newest first, with a chip for each follower to choose whose, and the
 * run asked for beside them; a caller who reads only its own runs sees that run alone.
 *
 * @extends ListPageLayout<SequenceRun>
 *
 * @deprecated
 */
#[TypeScript]
final class SequenceRunsPage extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'sequences/Runs';

    private const string FOLLOWER_PARAMETER = 'actor';

    public function __construct(
        #[DataResolver(SequenceRunItemDataResolver::class)]
        public readonly ClosureLazy|SequenceRunItem|Optional $run,
        #[Hidden, FromContainer(SequenceRunsRequest::class)]
        public readonly SequenceRunsRequest $request,
        #[Hidden, FromContainer(SequenceRunDataResolver::class)]
        public readonly SequenceRunDataResolver $requestedRun,
        #[Hidden, FromContainer(ActorVisibility::class)]
        public readonly ActorVisibility $visibility,
        #[Hidden, FromContainer(SequenceRunDataResolver::class)]
        public readonly SequenceRunDataResolver $requested,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Runs';
    }

    protected function query(): Builder
    {
        $follower = $this->follower();

        if ($follower === null) {
            return SequenceRun::query()->whereKey([]);
        }

        return FollowerRunQueryResolver::of($follower)->resolve();
    }

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::SequenceRuns)];
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Sequence, 'No sequence runs', 'No sequences have run here yet.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Sequence,
            'Runs',
            'Each run is one agent following a sequence. Choose one to see where it stands.',
        );
    }

    protected function views(): array
    {
        return SequenceViewList::of(true, SequenceViewList::RUNS);
    }

    protected function selectedKey(): string|null
    {
        return $this->requestedRun->resolve()?->id;
    }

    /**
     * Whose runs the list shows, one chip a follower, when there is more than one to choose from.
     *
     * @return list<PageLinkData>
     */
    protected function filters(): array
    {
        $followers = $this->followers();

        if (! self::hasFollowerChoice($followers)) {
            return [];
        }

        $names = ActorNameResolver::of($followers)->resolve();

        return array_map(fn (ActorReference $each) => $this->followerLinkOf($each, $names), $followers);
    }

    /**
     * Every actor that follows a run, for a caller who may read across owners; none for one who may not.
     *
     * @return list<ActorReference>
     */
    private function followers(): array
    {
        if ($this->visibility->canReadAcrossOwners()) {
            return SequenceFollowerResolver::all()->resolve();
        }

        return [];
    }

    /**
     * The follower whose runs show: the one the address names, the asked run's, or else the first.
     */
    private function follower(): ActorReference|null
    {
        if (! $this->visibility->canReadAcrossOwners()) {
            return null;
        }

        $requested = $this->requested->resolve();

        try {
            return match (true) {
                $this->request->hasFollower() => $this->request->follower(),
                $requested !== null => $requested->owningActor(),
                default => $this->followers()[0] ?? null,
            };
        } catch (InvalidActorText $unknown) {
            throw new NotFoundHttpException(previous: $unknown);
        }
    }

    private function followerLinkOf(ActorReference $each, ActorNameRegistry $names): PageLinkData
    {
        $name = $names->nameOf($each) ?? $each->text();
        $href = route('sequences.runs', [self::FOLLOWER_PARAMETER => $each->text()], false);

        return new PageLinkData($name, $href, $this->followerText() === $each->text());
    }

    /**
     * The shown follower as the address names it; null while there is none.
     */
    private function followerText(): string|null
    {
        $follower = $this->follower();

        if ($follower === null) {
            return null;
        }

        return $follower->text();
    }

    protected function itemOf(SequenceRun $run): ListPageItemData
    {
        $resource = $run->asResource();

        $href = route('sequences.run', [
            'run' => $resource->number,
            self::FOLLOWER_PARAMETER => $this->followerText(),
        ], false);

        return ListPageItemData::from([
            'key' => $resource->id,
            'label' => "Run {$resource->number}",
            'line' => $this->standingOf($run),
            'href' => $href,
        ]);
    }

    /**
     * Where a run stands: its sequence, and the step it is on or how it ended.
     */
    private function standingOf(SequenceRun $run): string
    {
        if ($run->status !== SequenceRunStatus::Running) {
            return "{$run->name} · ".ucfirst($run->status->value);
        }

        $stepCount = count($run->steps);
        $stepTitle = $run->currentStep();

        return "{$run->name} · step {$run->current_step} of {$stepCount} · {$stepTitle}";
    }

    /**

     * @param list<ActorReference> $followers

     */
    private static function hasFollowerChoice(array $followers): bool
    {
        return count($followers) >= 2;
    }
}
