<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Illuminate\Support\Collection;

/**
 * Reads what a version of an artifact holds, with the text of its files marked as such.
 */
final readonly class ArtifactContent
{
    public function __construct(private ArtifactDisk $disk, private ArtifactVersionFiles $versions) {}

    /**
     * The files of the version with their sizes, and the text of those named; refused for a version or a file that is
     * not there, and for more text than one answer takes. A file that is no text has none.
     *
     * @param  Artifact  $artifact
     * @param  int  $number  0 for an artifact without a version
     * @param  list<string>  $paths
     * @param  Option<int>  $newest  the newest version the reader may know of
     * @return array<string, mixed>
     */
    public function of(Artifact $artifact, int $number, array $paths, Option $newest = new None()): array
    {
        $files = $number === 0 && $artifact->version === 0
            ? new Collection()
            : $this->versions->keptAt($artifact, $number);

        $texts = $this->textsOf($files, $paths);

        $listed = [
            'id' => $artifact->id,
            'number' => $artifact->number,
            'type' => $artifact->type->value,
            'title' => $artifact->title,
            'version' => $number,
            'newestVersion' => $newest->getOrElse($artifact->version),
            'files' => $files->map(static fn (ArtifactFile $file, string $path): array => [
                'path' => $path,
                'bytes' => $file->size,
            ])->values()->all(),
        ];

        if ($texts === []) {
            return $listed;
        }

        return [
            ...$listed,
            'note' => $this->textNotePrompt(),
            'textsOfFiles' => $texts,
        ];
    }

    /**
     * @param  Collection<string, ArtifactFile>  $files
     * @param  list<string>  $paths
     * @return list<array<string, string>>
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

            $text = $this->disk->read($file->digest);

            $texts[] = mb_check_encoding($text, 'UTF-8')
                ? [
                    'path' => $path,
                    'textOfFile' => $text,
                ]
                : [
                    'path' => $path,
                    'notShown' => $this->noTextPrompt(),
                ];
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
}
