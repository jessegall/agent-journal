<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Data\ImageDraftData;
use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Enums\SelectionMode;
use Domain\Profiles\Http\Requests\ImageDraftRequest;
use Domain\Profiles\Http\Requests\ImageRequest;
use Domain\Profiles\Images\ProfileImageReader;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Profiles\Support\SelectionReviewer;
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
        private ImageRequest $request,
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
        $found = ToolkitSelection::query()->forProfile($profile->id)->active()->option();
        $saved = $this->images->imageOf($found);
        $image = $this->toolkits->imageOf($pins);
        $base = $this->toolkits->baseCommands();
        $now = array_diff($image->commands(), $base);
        $before = array_diff($saved->commands(), $base);
        $problem = $image->clashLine();

        $values = [
            'chosen' => $pins,
            'blocks' => $image->blocks(),
            'added' => array_values(array_diff($now, $before)),
            'removed' => array_values(array_diff($before, $now)),
        ];

        if ($problem->isDefined()) {
            return ImageDraftData::from([...$values, 'problem' => $problem]);
        }

        $save = SaveToolkitSelectionData::from([
            'version' => $found
                ->map(static fn (ToolkitSelection $selection): int => $selection->version)
                ->getOrElse(0),
            'mode' => SelectionMode::Save,
            'chosen' => $pins,
        ]);

        try {
            $preview = $this->reviewer->review($profile, $save)->fingerprint;
        } catch (DomainRefusal $refused) {
            return ImageDraftData::from([...$values, 'problem' => $refused->getMessage()]);
        }

        return ImageDraftData::from([...$values, 'preview' => $preview]);
    }
}
