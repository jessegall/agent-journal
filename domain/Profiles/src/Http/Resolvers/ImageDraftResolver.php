<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Data\ImageDraftData;
use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Enums\SelectionMode;
use Domain\Profiles\Http\Requests\ImageDraftRequest;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Images\ProfileImageReader;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Profiles\Support\SelectionReviewer;
use Domain\Toolkits\Dto\ToolkitImage;
use Domain\Toolkits\ToolkitsApi;
use Override;

/**
 * Reviews the toolkits a user put on the image and did not save yet.
 *
 * @implements PageResolver<ImageDraftData>
 */
final readonly class ImageDraftResolver implements PageResolver
{
    public function __construct(
        private ProfileRequest $request,
        private ImageDraftRequest $draft,
        private SelectionReviewer $reviewer,
        private ProfileImageReader $images,
        private ToolkitsApi $toolkits,
    ) {}

    /**
     * The change with its blocks, what it adds and takes away, and why it cannot be saved when it cannot.
     */
    #[Override]
    public function resolve(): ImageDraftData
    {
        $profile = $this->request->record();
        $pins = $this->draft->chosen();
        $found = $profile->findToolkitSelection();
        $image = $this->toolkits->imageOf($pins);

        $values = [
            'chosen' => $pins,
            'blocks' => $image->blocks(),
            ...$this->commandChanges($this->images->imageOf($found), $image),
        ];

        if ($image->clashLine()->isDefined()) {
            return ImageDraftData::from([
                ...$values,
                'problem' => $image->clashLine(),
            ]);
        }

        return $this->reviewed($values, $profile, $pins, $found);
    }

    /**
     * The commands the change adds to the saved image and those it takes away.
     *
     * @param  ToolkitImage  $saved
     * @param  ToolkitImage  $image
     * @return array{added: list<string>, removed: list<string>}
     */
    private function commandChanges(ToolkitImage $saved, ToolkitImage $image): array
    {
        $base = $this->toolkits->baseCommands();
        $now = array_diff($image->commands(), $base);
        $before = array_diff($saved->commands(), $base);

        return [
            'added' => array_values(array_diff($now, $before)),
            'removed' => array_values(array_diff($before, $now)),
        ];
    }

    /**
     * The change with the fingerprint a Save of it sends along, or with why it would be refused.
     *
     * @param  array<string, mixed>  $values
     * @param  Profile  $profile
     * @param  list<string>  $pins
     * @param  Option<ToolkitSelection>  $found
     * @return ImageDraftData
     */
    private function reviewed(array $values, Profile $profile, array $pins, Option $found = new None()): ImageDraftData
    {
        $save = SaveToolkitSelectionData::from([
            'version' => $found
                ->map(static fn (ToolkitSelection $selection): int => $selection->version)
                ->getOrElse(0),
            'mode' => SelectionMode::Save,
            'chosen' => $pins,
        ]);

        try {
            $preview = $this->reviewer->review($profile->asResource(), $save)->fingerprint;

            return ImageDraftData::from([
                ...$values,
                'preview' => $preview,
            ]);
        } catch (DomainRefusal $refused) {
            return ImageDraftData::from([
                ...$values,
                'problem' => $refused->getMessage(),
            ]);
        }
    }
}
