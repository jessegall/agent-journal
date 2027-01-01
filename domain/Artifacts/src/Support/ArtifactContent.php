<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Data\ArtifactContentData;
use Domain\Artifacts\Data\ContentFileData;
use Domain\Artifacts\Data\ContentScreenData;
use Domain\Artifacts\Data\DrawnSystemData;
use Domain\Artifacts\Data\FileTextData;
use Domain\Artifacts\Dto\ScreensNotice;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;

/**
 * Reads what a version of an artifact holds, with the text of its files marked as such.
 */
final readonly class ArtifactContent
{
    public function __construct(
        private ArtifactDisk $disk,
        private ArtifactVersionFiles $versions,
        private DesignSystemsInForce $systems,
    ) {}

    /**
     * The files of the version with their sizes, and the text of those named; refused for a version or a file that is
     * not there, and for more text than one answer takes. A file that is no text has none.
     *
     * @param  Artifact  $artifact
     * @param  int  $number  0 for an artifact without a version
     * @param  list<string>  $paths
     * @param  Option<int>  $newest  the newest version the reader may know of
     * @return ArtifactContentData
     */
    public function of(Artifact $artifact, int $number, array $paths, Option $newest = new None()): ArtifactContentData
    {
        $files = $this->filesAt($number, $artifact);

        $texts = $this->textsOf($files, $paths);

        $listed = $files->map(
            static fn (ArtifactFile $file, string $path): ContentFileData => new ContentFileData($path, $file->size),
        )->values()->all();

        $isSystem = $artifact->type->is(ArtifactType::System);

        $drawn = $artifact->versionNumbered($number);
        $designSystem = $isSystem ? Optional::create() : $this->systemOf($drawn);
        $note = $texts === [] ? Optional::create() : $this->textNotePrompt();
        $textsOfFiles = $texts === [] ? Optional::create() : $texts;

        return new ArtifactContentData(
            $artifact->id,
            $artifact->number,
            $artifact->type->value,
            $artifact->title,
            $number,
            $newest->getOrElse($artifact->version),
            $listed,
            $this->screensOf($drawn),
            $designSystem,
            $note,
            $textsOfFiles,
        );
    }

    /**
     * Each screen of the version and whether it is shown.
     *
     * @param  Option<ArtifactVersion>  $drawn
     * @return list<ContentScreenData>
     */
    private function screensOf(Option $drawn = new None()): array
    {
        foreach ($drawn as $version) {
            $screens = ArtifactScreen::query()->forVersion($version->id)
                ->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get();

            return $screens->map($this->screenOf(...))->values()->all();
        }

        return [];
    }

    /**
     * The screen with where it stands, and why when it is not shown.
     */
    private function screenOf(ArtifactScreen $screen): ContentScreenData
    {
        $reason = ScreensNotice::reasonOf($screen);

        $state = match ($screen->state) {
            ScreenState::Shown => 'shown',
            ScreenState::Waiting, ScreenState::Writing => 'being_made',
            ScreenState::NotShown => 'not_shown',
            ScreenState::Unmade => 'not_made',
        };

        return new ContentScreenData(
            $screen->name,
            __("artifacts.prompts.read.screen.{$state}"),
            $reason->getOrCall(Optional::create(...)),
        );
    }

    /**
     * The design system version the version was drawn with; "none" without one. Its title only while somebody's choice
     * of it holds.
     *
     * @param  Option<ArtifactVersion>  $drawn
     * @return DrawnSystemData|string
     */
    private function systemOf(Option $drawn = new None()): DrawnSystemData|string
    {
        foreach ($drawn as $version) {
            $id = $version->system_artifact_id;

            if ($id === null) {
                continue;
            }

            $title = $this->systems->named($id)->map(static fn (SystemInForce $found): string => $found->system->title);

            return new DrawnSystemData($id, (int) $version->system_version, $title->getOrCall(Optional::create(...)));
        }

        return 'none';
    }

    /**
     * @param  Collection<string, ArtifactFile>  $files
     * @param  list<string>  $paths
     * @return list<FileTextData>
     */
    private function textsOf(Collection $files, array $paths): array
    {
        $texts = [];
        $bytes = 0;

        foreach (array_unique($paths) as $path) {
            $file = $files->get($path) ?? throw ArtifactRefused::fileMissing($path);
            $bytes += $file->size;

            if ($bytes > ArtifactLimits::CALL_BYTE_LIMIT) {
                throw ArtifactRefused::readTooLarge(ArtifactLimits::CALL_BYTE_LIMIT);
            }

            $textOfFile = $this->disk->read($file->digest);

            $texts[] = mb_check_encoding($textOfFile, 'UTF-8')
                ? new FileTextData($path, textOfFile: $textOfFile)
                : new FileTextData($path, notShown: $this->noTextPrompt());
        }

        return $texts;
    }

    /**
     * How the texts of files are to be read.
     */
    private function textNotePrompt(): string
    {
        return __('artifacts.prompts.read.text_of_a_file');
    }

    /**
     * That a file holds no text.
     */
    private function noTextPrompt(): string
    {
        return __('artifacts.prompts.read.no_text');
    }

    /**
     * The files of the version.
     *
     * @param  int  $number
     * @param  Artifact  $artifact
     * @return Collection<string, ArtifactFile>
     */
    private function filesAt(int $number, Artifact $artifact): Collection
    {
        if ($number === 0 && $artifact->version === 0) {
            return new Collection();
        }

        return $this->versions->keptAt($artifact, $number);
    }
}
