<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Sessions\AgentSessionReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Toolkits\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ImageData;
use Domain\Toolkits\Data\ImageRepairData;
use Domain\Toolkits\Data\ImageSaveData;
use Domain\Toolkits\Data\ImageStepsData;
use Domain\Toolkits\Dto\ProfileImage;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Http\Requests\ImageRequest;
use Domain\Toolkits\Images\ImageBlockReader;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitChoice;
use Domain\Toolkits\Models\ToolkitSelection;
use Domain\Toolkits\Support\WordJoiner;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The image of the profile the address names.
 *
 * @implements PageResolver<ImageData>
 */
final readonly class ImageResolver implements PageResolver
{
    /**
     * The saves limit.
     */
    private const int SAVES_LIMIT = 50;

    public function __construct(
        private ImageRequest $request,
        private ActorNameReader $names,
        private AgentSessionReader $sessions,
        private ProfilesApi $profiles,
    ) {}

    /**
     * The image with its toolkits, whether agents have it, its build and its Saves.
     */
    #[Override]
    public function resolve(): ImageData
    {
        $profile = $this->request->record();
        $selection = ToolkitSelection::query()->forProfile($profile->id)->active()->option();
        $build = ToolkitBuild::query()->inUse()->forProfile($profile->id)->newestFirst()->option();
        $image = ProfileImage::of($selection->getOrElse(null), $build->getOrElse(null));
        $agentActorIds = $this->profiles->agentActorIdsOf($profile->id);
        $keeping = $this->sessions->countOnImages($agentActorIds);
        $blocks = new ImageBlockReader()->blocksOf($image);

        return ImageData::from([
            'profileId' => $profile->id,
            'name' => $profile->name,
            'meta' => __('toolkits.image.meta'),
            'state' => $image->state(),
            'sentence' => trim(self::sentenceOf($image).' '.trans_choice('toolkits.image.keeping', $keeping)),
            'steps' => self::stepsOf($image)->getOrElse(Optional::create()),
            'repair' => $image->incompleteBuild()->map(ImageRepairData::ofBuild(...))->getOrElse(Optional::create()),
            'blocks' => $blocks,
            'baseLine' => __('toolkits.image.base'),
            'baseCommands' => new CatalogueEntrySource()->baseCommands(),
            'saves' => $selection->map($this->savesOf(...))->getOrElse([]),
            'version' => $selection->map(static fn (ToolkitSelection $found): int => $found->version)->getOrElse(0),
            'saveHref' => ReaderActionAddress::withoutRecord(SaveToolkitSelectionCommand::class, [
                'profile' => $profile->id,
                'notice' => __('toolkits.image.saved'),
            ]),
            'arrangeHref' => ReaderActionAddress::withoutRecord(ArrangeToolkitSelectionCommand::class, [
                'profile' => $profile->id,
                'notice' => '',
            ]),
        ]);
    }

    /**
     * Whether new agents have the image, or what they wait for.
     */
    private static function sentenceOf(ProfileImage $image): string
    {
        $toolkit = $image->stepAtHand()
            ->flatMap($image->toolkitOfStep(...))
            ->map(static fn (FrozenEntryData $holder): string => $holder->name);

        $leftOut = $image->leftOutCommands();
        $leftOutLine = WordJoiner::of($leftOut);

        return match ($image->status()) {
            BuildStatus::Ready => __('toolkits.image.ready'),
            BuildStatus::Queued => __('toolkits.image.queued'),
            BuildStatus::Building => $toolkit
                ->map(static fn (string $name): string => __('toolkits.image.building', ['name' => $name]))
                ->getOrElse(__('toolkits.image.assembling')),
            BuildStatus::Checking => __('toolkits.image.checking'),
            BuildStatus::Partial => trans_choice('toolkits.image.partial', count($leftOut), ['commands' => $leftOutLine]),
            BuildStatus::Failed => $toolkit
                ->map(static fn (string $name): string => __('toolkits.image.failed', ['name' => $name]))
                ->getOrElse(__('toolkits.image.failed_whole')),
            BuildStatus::Interrupted => __('toolkits.image.interrupted'),
        };
    }

    /**
     * How far the build is while one waits or runs: a step for each install step, and one to put it together and check it.
     *
     * @param  ProfileImage  $image
     * @return Option<ImageStepsData>
     */
    private static function stepsOf(ProfileImage $image): Option
    {
        $count = count($image->stepKeys()) + 1;
        $done = count($image->finishedSteps());

        $steps = ImageStepsData::from([
            'count' => $count,
            'done' => $done,
            'line' => __('toolkits.image.step', ['step' => min($count, $done + 1), 'count' => $count]),
        ]);

        return Option::fromValue($steps)->filter(static fn (): bool => $image->status()->isOneOf(
            BuildStatus::Queued,
            BuildStatus::Building,
            BuildStatus::Checking,
        ));
    }

    /**
     * The Saves of the image, newest first.
     *
     * @param  ToolkitSelection  $selection
     * @return list<ImageSaveData>
     */
    private function savesOf(ToolkitSelection $selection): array
    {
        $choices = $selection->getNewestChoices(self::SAVES_LIMIT);
        $names = $this->names->namesOf($choices->pluck('actor_id')->unique()->values()->all());
        $saves = [];

        foreach ($choices as $choice) {
            $saves[] = ImageSaveData::from([
                'number' => $choice->number,
                'title' => __('toolkits.image.save', [
                    'number' => $choice->number,
                    'toolkits' => $choice->manifest->chosenLine(),
                ]),
                'savedAt' => $choice->created_at?->toIso8601String(),
                'savedBy' => $names[$choice->actor_id],
                'isInUse' => $choice->number === $selection->applied_version,
                'blocks' => self::blocksOf($choice),
            ]);
        }

        return $saves;
    }

    /**
     * The toolkits the Save held.
     *
     * @param  ToolkitChoice  $choice
     * @return list<ImageBlockData>
     */
    private static function blocksOf(ToolkitChoice $choice): array
    {
        $tree = $choice->manifest->tree();
        $blocks = [];

        foreach ($choice->manifest->chosenToolkits() as $toolkit) {
            $blocks[] = ImageBlockData::plain($toolkit, $tree, '');
        }

        return $blocks;
    }
}
