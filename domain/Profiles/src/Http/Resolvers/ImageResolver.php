<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\AgentSessionReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Profiles\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Profiles\Data\ImageData;
use Domain\Profiles\Data\ImageSaveData;
use Domain\Profiles\Data\ImageStepsData;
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

        return ImageData::builder()
            ->profileId($profile->id)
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
            ->saveHref(self::saveAddressOf($profile))
            ->arrangeHref(self::arrangeAddressOf($profile))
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
     * The address that saves the profile's toolkits.
     */
    private static function saveAddressOf(Profile $profile): string
    {
        return ReaderActionAddress::withoutRecord(SaveToolkitSelectionCommand::class, [
            'profile' => $profile->id,
            'notice' => __('profiles.image.saved'),
        ]);
    }

    /**
     * The address that keeps the order of the profile's toolkits.
     */
    private static function arrangeAddressOf(Profile $profile): string
    {
        return ReaderActionAddress::withoutRecord(ArrangeToolkitSelectionCommand::class, ['profile' => $profile->id]);
    }
}
