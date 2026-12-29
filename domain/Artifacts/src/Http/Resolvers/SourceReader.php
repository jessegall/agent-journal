<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Http\Data\ArtifactSourceData;
use Domain\Artifacts\Http\Data\SourceFileData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactLimits;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Number;

/**
 * Reads the source of a version as text.
 */
final readonly class SourceReader
{
    /**
     * How many bytes of one file the page shows.
     */
    private const int SHOWN_BYTE_LIMIT = 200_000;

    private const array LANGUAGES = [
        'html' => 'html',
        'css' => 'css',
        'json' => 'json',
    ];

    public function __construct(private ArtifactDisk $disk, private UrlGenerator $urls) {}

    /**
     * The files of the version, the open one as text, and what its screens leave out.
     *
     * @param  Artifact  $artifact
     * @param  int  $number
     * @param  int  $fileNumber  from 1
     * @return ArtifactSourceData
     */
    public function sourceOf(Artifact $artifact, int $number, int $fileNumber): ArtifactSourceData
    {
        $files = $artifact->filesAt($number)->sortKeys()->values()->all();
        $open = min($fileNumber, max(1, count($files)));
        $listed = [];

        foreach ($files as $index => $file) {
            $listed[] = new SourceFileData(
                $file->name->get(),
                Number::fileSize($file->size),
                $this->urls->route('artifacts.source', [
                    $artifact->id,
                    $number,
                    'file' => $index + 1,
                ]),
                $index + 1 === $open,
            );
        }

        $shown = Option::fromValue($files[$open - 1] ?? null);
        [$code, $note] = $shown->map($this->textOf(...))->getOrElse([new None(), new None()]);

        $language = $shown->flatMap(static fn (ArtifactFile $file): Option => Option::fromValue(
            self::LANGUAGES[pathinfo($file->name->get(), PATHINFO_EXTENSION)] ?? null,
        ));

        $leftOut = $artifact->versionNumbered($number)->map($this->leftOutOf(...))->getOrElse([]);

        return new ArtifactSourceData($listed, $code, $language, $note, $leftOut);
    }

    /**
     * The text of the file and the note beside it: a font or bytes that are no text have no text.
     *
     * @param  ArtifactFile  $file
     * @return array{Option<string>, Option<string>}
     */
    private function textOf(ArtifactFile $file): array
    {
        if ($file->type->is(ArtifactFileType::Font)) {
            return [new None(), new Some(__('artifacts.source.font'))];
        }

        $text = $this->disk->read($file->digest);
        $isCut = strlen($text) > self::SHOWN_BYTE_LIMIT;
        $shown = $isCut ? mb_strcut($text, 0, self::SHOWN_BYTE_LIMIT, 'UTF-8') : $text;

        if (! mb_check_encoding($shown, 'UTF-8')) {
            return [new None(), new Some(__('artifacts.source.no_text'))];
        }

        return [new Some($shown), Option::when($isCut, static fn (): string => __('artifacts.source.cut'))];
    }

    /**
     * What the screens of the version do not show, each line once.
     *
     * @param  ArtifactVersion  $version
     * @return list<string>
     */
    private function leftOutOf(ArtifactVersion $version): array
    {
        $lines = [];
        $screens = ArtifactScreen::query()->forVersion($version->id)->limit(ArtifactLimits::SCREEN_LIMIT)->get();

        foreach ($screens as $screen) {
            foreach ($screen->left_out['notes'] ?? [] as $note) {
                $names = implode(', ', $note['names'] ?? []);
                $line = __("artifacts.left_out.{$note['reason']}", ['name' => $names]);

                $lines[$line] = $line;
            }
        }

        return array_values($lines);
    }
}
