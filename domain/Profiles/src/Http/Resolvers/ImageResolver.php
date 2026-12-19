<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\AgentSessionReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageMenuData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Profiles\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Profiles\Data\ImageData;
use Domain\Profiles\Data\ImageSaveData;
use Domain\Profiles\Data\ImageStepsData;
use Domain\Profiles\Enums\SelectionMode;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Images\ProfileImageReader;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ToolkitChoice;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\Dto\ToolkitImage;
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
        private ProfileRequest $request,
        private ActorNameReader $names,
        private AgentSessionReader $sessions,
        private ProfileImageReader $images,
        private ToolkitsApi $toolkits,
    ) {}

    /**
     * The image with its toolkits, whether agents have it, its build and its Saves.
     */
    #[Override]
    public function resolve(): ImageData
    {
        $profile = $this->request->record();
        $selection = $profile->findToolkitSelection();
        $image = $this->images->imageOf($selection);
        $keeping = $this->sessions->countOnImages($profile->agentActorIds());
        $version = $selection->map(static fn (ToolkitSelection $found): int => $found->version)->getOrElse(0);

        $appliedVersion = $selection->map(
            static fn (ToolkitSelection $found): int => $found->applied_version,
        )->getOrElse(0);

        $arrangeHref = ReaderActionAddress::withoutRecord(ArrangeToolkitSelectionCommand::class, [
            'profile' => $profile->id,
        ]);

        return ImageData::builder()
            ->profileId($profile->id)
            ->name($profile->name)
            ->state($image->state())
            ->statusLine($image->statusLine())
            ->runningLine(trans_choice('profiles.image.keeping', $keeping))
            ->steps(self::stepsOf($image)->getOrElse(Optional::create()))
            ->repair($image->repair($appliedVersion)->getOrElse(Optional::create()))
            ->blocks($image->blocks())
            ->baseLine(__('profiles.image.base'))
            ->baseCommands($image->baseCommands)
            ->saves($selection->map($this->savesOf(...))->getOrElse([]))
            ->version($version)
            ->saveHref(self::saveAddressOf($profile, ['notice' => __('profiles.image.saved')]))
            ->arrangeHref($arrangeHref)
            ->actions(self::actionsOf($profile, $image, $version))
            ->build();
    }

    /**
     * How far the build is while one waits or runs: a step for each install step, and one to put it together and check it.
     *
     * @param  ToolkitImage  $image
     * @return Option<ImageStepsData>
     */
    private static function stepsOf(ToolkitImage $image): Option
    {
        $count = count($image->stepKeys()) + 1;
        $done = count($image->finishedSteps());

        $steps = ImageStepsData::from([
            'count' => $count,
            'done' => $done,
            'line' => __('profiles.image.step', [
                'step' => min($count, $done + 1),
                'count' => $count,
            ]),
        ]);

        return Option::fromValue($steps)->filter($image->isBuilding(...));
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
        $pins = $choices->map(static fn (ToolkitChoice $choice): array => $choice->manifest->pins())->all();
        $images = $this->toolkits->imagesOf($pins);
        $saves = [];

        foreach ($choices as $position => $choice) {
            $saves[] = ImageSaveData::from([
                'number' => $choice->number,
                'title' => __('profiles.image.save', [
                    'number' => $choice->number,
                    'toolkits' => $choice->manifest->chosenLine(),
                ]),
                'savedAt' => $choice->created_at,
                'savedBy' => $names[$choice->actor_id],
                'isInUse' => $choice->number === $selection->applied_version,
                'blocks' => $images[$position]->blocks(),
            ]);
        }

        return $saves;
    }

    /**
     * The menu of the image: its profile, and Delete while it holds a toolkit, which saves it with none.
     */
    private static function actionsOf(Profile $profile, ToolkitImage $image, int $version): PageActionSetData
    {
        $openProfile = PageActionData::visit(__('profiles.image.open_profile'), route('profiles.show', $profile->id));
        $actions = [$openProfile];

        if ($image->toolkitNames() !== []) {
            $address = self::saveAddressOf($profile, [
                'version' => $version,
                'mode' => SelectionMode::Save->value,
                'notice' => __('profiles.image.deleted', ['name' => $profile->name]),
            ]);

            $confirm = __('profiles.image.delete_confirm', ['name' => $profile->name]);

            $actions[] = PageActionData::post(__('profiles.image.delete'), $address)
                ->withConfirm($confirm)
                ->asDangerous();
        }

        $menu = PageMenuData::from([
            'label' => __('profiles.image.menu', ['name' => $profile->name]),
            'actions' => $actions,
        ]);

        return PageActionSetData::from([
            'primary' => Optional::create(),
            'menu' => $menu,
        ]);
    }

    /**
     * The address that saves the profile's image with the values given.
     *
     * @param  Profile  $profile
     * @param  array<string, string|int>  $values
     * @return string
     */
    private static function saveAddressOf(Profile $profile, array $values): string
    {
        return ReaderActionAddress::withoutRecord(SaveToolkitSelectionCommand::class, [
            'profile' => $profile->id,
            ...$values,
        ]);
    }
}
