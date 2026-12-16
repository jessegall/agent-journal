<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\CatalogEntrySource;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ImageDraftData;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Dto\ProfileImage;
use Domain\Toolkits\Enums\SelectionMode;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Requests\ImageDraftRequest;
use Domain\Toolkits\Http\Requests\ImageRequest;
use Domain\Toolkits\ImageBlockReader;
use Domain\Toolkits\ListedWords;
use Domain\Toolkits\Models\ToolkitSelection;
use Domain\Toolkits\SelectionReviewer;
use Override;

/**
 * Reviews the toolkits a person put on the image and did not save yet.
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
        $saved = ProfileImage::of($selection, null);
        $image = ProfileImage::ofPins($chosen, new CatalogEntrySource()->treeOfPins($chosen));
        $base = new CatalogEntrySource()->baseCommands();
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

        if ($problem !== '') {
            return ImageDraftData::from([...$values, 'problem' => $problem, 'preview' => '']);
        }

        try {
            $preview = $this->previewOf($profile, $selection->version ?? 0, $chosen);
        } catch (ToolkitRefused $refused) {
            return ImageDraftData::from([...$values, 'problem' => $refused->getMessage(), 'preview' => '']);
        }

        return ImageDraftData::from([...$values, 'problem' => '', 'preview' => $preview]);
    }

    /**
     * Which command names two toolkits both give, as that cannot be saved; empty when there are none.
     */
    private static function problemOf(ProfileImage $image): string
    {
        $commands = $image->clashingCommands();

        if ($commands === []) {
            return '';
        }

        return trans_choice('toolkits.image.clash', count($commands), ['commands' => ListedWords::of($commands)]);
    }

    /**
     * The fingerprint of the review a Save of these toolkits sends back.
     *
     * @param  Profile  $profile
     * @param  int  $version
     * @param  list<EntryReferenceData>  $chosen
     * @return string
     *
     * @throws ToolkitRefused
     */
    private function previewOf(Profile $profile, int $version, array $chosen): string
    {
        $data = SaveToolkitSelectionData::from([
            'version' => $version,
            'mode' => SelectionMode::Save,
            'chosen' => $chosen,
            'preview' => '',
        ]);

        return $this->reviewer->review($profile->asResource(), $data)->fingerprint;
    }
}
