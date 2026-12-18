<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Catalog\SelectionReviewer;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ImageDraftData;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Dto\ProfileImage;
use Domain\Toolkits\Enums\SelectionMode;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Requests\ImageDraftRequest;
use Domain\Toolkits\Http\Requests\ImageRequest;
use Domain\Toolkits\Images\ImageBlockReader;
use Domain\Toolkits\Models\ToolkitSelection;
use Domain\Toolkits\Support\WordJoiner;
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
    ) {}

    /**
     * The change with its blocks, what it adds and takes away, and why it cannot be saved when it cannot.
     */
    #[Override]
    public function resolve(): ImageDraftData
    {
        $profile = $this->request->record();
        $chosen = $this->draft->chosen();
        $selection = ToolkitSelection::query()->forProfile($profile->id)->active()->option()->getOrElse(null);
        $saved = ProfileImage::of($selection);
        $image = ProfileImage::ofPins($chosen, new CatalogueEntrySource()->treeOfPins($chosen));
        $base = new CatalogueEntrySource()->baseCommands();
        $now = array_diff($image->commands(), $base);
        $before = array_diff($saved->commands(), $base);
        $problem = self::problemOf($image);
        $pins = array_map(static fn (EntryReferenceData $pin): string => $pin->pin(), $chosen);

        $values = [
            'chosen' => $pins,
            'blocks' => new ImageBlockReader()->blocksOf($image),
            'added' => array_values(array_diff($now, $before)),
            'removed' => array_values(array_diff($before, $now)),
        ];

        if ($problem->isDefined()) {
            return ImageDraftData::from([...$values, 'problem' => $problem->get(), 'preview' => '']);
        }

        $save = SaveToolkitSelectionData::from([
            'version' => Option::fromValue($selection)->map(static fn (ToolkitSelection $found): int => $found->version)->getOrElse(0),
            'mode' => SelectionMode::Save,
            'chosen' => $pins,
        ]);

        try {
            $preview = $this->reviewer->review($profile->asResource(), $save, $chosen)->fingerprint;
        } catch (ToolkitRefused $refused) {
            return ImageDraftData::from([...$values, 'problem' => $refused->getMessage(), 'preview' => '']);
        }

        return ImageDraftData::from([...$values, 'problem' => '', 'preview' => $preview]);
    }

    /**
     * Which command names two toolkits both give, as that cannot be saved; empty when there are none.
     *
     * @param  ProfileImage  $image
     * @return Option<string>
     */
    private static function problemOf(ProfileImage $image): Option
    {
        $commands = $image->clashingCommands();

        if ($commands === []) {
            return new None();
        }

        return new Some(trans_choice('toolkits.image.clash', count($commands), ['commands' => WordJoiner::of($commands)]));
    }
}
