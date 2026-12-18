<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Sessions\AgentSessionReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageMenuData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Toolkits\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ImageData;
use Domain\Toolkits\Data\ImageRepairData;
use Domain\Toolkits\Data\ImageSaveData;
use Domain\Toolkits\Data\ImageStepsData;
use Domain\Toolkits\Dto\ProfileImage;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\SelectionMode;
use Domain\Toolkits\Http\Requests\ImageRequest;
use Domain\Toolkits\Images\AppliedBuildReader;
use Domain\Toolkits\Images\ImageBlockReader;
use Domain\Toolkits\Models\ToolkitChoice;
use Domain\Toolkits\Models\ToolkitSelection;
use Override;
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
        private AppliedBuildReader $builds,
    ) {}

    /**
     * The image with its toolkits, whether agents have it, its build and its Saves.
     */
    #[Override]
    public function resolve(): ImageData
    {
        $profile = $this->request->record();
        $selection = ToolkitSelection::query()->forProfile($profile->id)->active()->option();
        $build = $this->builds->newestOf($selection);
        $image = ProfileImage::of($selection->getOrElse(null), $build->getOrElse(null));
        $agentActorIds = $this->profiles->agentActorIdsOf($profile->id);
        $keeping = $this->sessions->countOnImages($agentActorIds);
        $blocks = new ImageBlockReader()->blocksOf($image);
        $version = $selection->map(static fn (ToolkitSelection $found): int => $found->version)->getOrElse(0);
        $appliedVersion = $selection->map(static fn (ToolkitSelection $found): int => $found->applied_version)->getOrElse(0);

        return ImageData::from([
            'profileId' => $profile->id,
            'name' => $profile->name,
            'state' => $image->state(),
            'statusLine' => $image->statusLine(),
            'runningLine' => trans_choice('toolkits.image.keeping', $keeping),
            'steps' => self::stepsOf($image)->getOrElse(Optional::create()),
            'repair' => $image->incompleteBuild()->map(ImageRepairData::forBuild(?, $appliedVersion))->getOrElse(Optional::create()),
            'blocks' => $blocks,
            'baseLine' => __('toolkits.image.base'),
            'baseCommands' => new CatalogueEntrySource()->baseCommands(),
            'saves' => $selection->map($this->savesOf(...))->getOrElse([]),
            'version' => $version,
            'saveHref' => self::saveAddressOf($profile, ['notice' => __('toolkits.image.saved')]),
            'arrangeHref' => ReaderActionAddress::withoutRecord(ArrangeToolkitSelectionCommand::class, [
                'profile' => $profile->id,
            ]),
            'actions' => self::actionsOf($profile, $image, $version),
        ]);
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
                'savedAt' => $choice->created_at,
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
            $blocks[] = ImageBlockData::plain($toolkit, $tree);
        }

        return $blocks;
    }

    /**
     * The menu of the image: its profile, and Delete while it holds a toolkit, which saves it with none.
     */
    private static function actionsOf(ProfileResource $profile, ProfileImage $image, int $version): PageActionSetData
    {
        $openProfile = PageActionData::visit(__('toolkits.image.open_profile'), route('profiles.show', $profile->id));
        $actions = [$openProfile];

        if ($image->toolkitNames() !== []) {
            $address = self::saveAddressOf($profile, [
                'version' => $version,
                'mode' => SelectionMode::Save->value,
                'notice' => __('toolkits.image.deleted', ['name' => $profile->name]),
            ]);

            $confirm = __('toolkits.image.delete_confirm', ['name' => $profile->name]);

            $actions[] = PageActionData::post(__('toolkits.image.delete'), $address)
                ->withConfirm($confirm)
                ->asDangerous();
        }

        $menu = PageMenuData::from([
            'label' => __('toolkits.image.menu', ['name' => $profile->name]),
            'actions' => $actions,
        ]);

        return PageActionSetData::from(['primary' => Optional::create(), 'secondary' => [], 'menu' => $menu]);
    }

    /**
     * The address that saves the profile's image with the values given.
     *
     * @param  ProfileResource  $profile
     * @param  array<string, string|int>  $values
     * @return string
     */
    private static function saveAddressOf(ProfileResource $profile, array $values): string
    {
        return ReaderActionAddress::withoutRecord(SaveToolkitSelectionCommand::class, [
            'profile' => $profile->id,
            ...$values,
        ]);
    }
}
