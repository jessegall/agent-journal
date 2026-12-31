<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Http\Data\ArtifactSourceData;
use Domain\Artifacts\Http\Data\SourceFileData;
use Domain\Artifacts\Http\Requests\ArtifactSourceRequest;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Still\LeftOutNote;
use Domain\Artifacts\Support\ArtifactDisk;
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
     * @param  ArtifactSourceRequest  $request
     * @return ArtifactSourceData
     */
    public function sourceOf(ArtifactSourceRequest $request): ArtifactSourceData
    {
        $artifact = $request->record();
        $number = $request->versionNumber();
        $files = $request->version()->get()->files()->sortKeys()->values()->all();
        $open = min($request->fileNumber(), max(1, count($files)));
        $listed = [];

        foreach ($files as $index => $file) {
            $listed[] = SourceFileData::from([
                'path' => $file->name->get(),
                'size' => Number::fileSize($file->size),
                'href' => $this->urls->route('artifacts.source', [
                    $artifact->id,
                    $number,
                    'file' => $index + 1,
                ]),
                'isShown' => $index + 1 === $open,
            ]);
        }

        $shown = Option::fromValue($files[$open - 1] ?? null);
        [$code, $note] = $shown->map($this->textOf(...))->getOrElse([new None(), new None()]);

        $language = $shown->flatMap(static fn (ArtifactFile $file): Option => Option::fromValue(
            self::LANGUAGES[pathinfo($file->name->get(), PATHINFO_EXTENSION)] ?? null,
        ));

        return ArtifactSourceData::from([
            'files' => $listed,
            'code' => $code,
            'language' => $language,
            'note' => $note,
            'leftOut' => $this->leftOutOf($request->screens()),
        ]);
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
        $shown = $this->shownText($isCut, $text);

        if (! mb_check_encoding($shown, 'UTF-8')) {
            return [new None(), new Some(__('artifacts.source.no_text'))];
        }

        return [new Some($shown), Option::when($isCut, static fn (): string => __('artifacts.source.cut'))];
    }

    /**
     * What the screens do not show, each line once.
     *
     * @param  list<ArtifactScreen>  $screens
     * @return list<string>
     */
    private function leftOutOf(array $screens): array
    {
        $lines = [];

        foreach ($screens as $screen) {
            foreach ($screen->leftOutNotes() as $note) {
                $line = $this->lineOf($note);

                $lines[$line] = $line;
            }
        }

        return array_values($lines);
    }

    /**
     * The note as a line for a reader.
     */
    private function lineOf(LeftOutNote $note): string
    {
        return __("artifacts.left_out.{$note->reason->value}", ['name' => implode(', ', $note->names)]);
    }

    /**
     * The text as far as it is shown.
     */
    private function shownText(bool $isCut, string $text): string
    {
        if (! $isCut) {
            return $text;
        }

        return mb_strcut($text, 0, self::SHOWN_BYTE_LIMIT, 'UTF-8');
    }
}
