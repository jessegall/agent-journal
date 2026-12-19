<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CodeLanguage;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Enums\FilePreviewType;
use Domain\Core\Inboxes\Contracts\PreviewableUpload;
use Illuminate\Support\Number;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file as its preview shows it: how it shows, its name and extension, its text or the HTML of its Markdown, the
 * language of its code, the address an image or a PDF loads from, and the notice of a file that shows nothing.
 */
#[TypeScript]
final class FilePreviewData extends JournalData
{
    /**
     * The most lines of its text a thumbnail shows.
     */
    private const int THUMBNAIL_LINE_LIMIT = 12;

    /**
     * The most characters of its text a thumbnail shows, for text whose lines are long.
     */
    private const int THUMBNAIL_LENGTH_LIMIT = 800;

    /**
     * @param  FilePreviewType  $type
     * @param  string  $name
     * @param  string  $extension
     * @param  Option<string>  $text
     * @param  Option<string>  $html
     * @param  Option<string>  $language
     * @param  Option<string>  $contentHref
     * @param  PageNoticeData|Optional  $notice
     */
    public function __construct(
        public readonly FilePreviewType $type,
        public readonly string $name,
        public readonly string $extension,
        public readonly Option $text,
        public readonly Option $html,
        public readonly Option $language,
        public readonly Option $contentHref,
        public readonly PageNoticeData|Optional $notice = new Optional(),
    ) {}

    /**
     * The whole preview of the file: its text read once, the HTML of its Markdown and the notice of a file that shows
     * nothing.
     */
    public static function of(PreviewableUpload $file, string $contentHref): self
    {
        $text = $file->readableText();
        $preview = self::basedOn($file, $text, $contentHref);

        return clone ($preview, [
            'html' => self::htmlOf($preview->type, $text),
            'notice' => self::noticeOf($preview->type, $file)->getOrElse(Optional::create()),
        ]);
    }

    /**
     * The small preview of the file on its tile: the start of its text, or the address of its image.
     */
    public static function thumbnailOf(PreviewableUpload $file, string $contentHref): self
    {
        $text = $file->textStart(self::THUMBNAIL_LENGTH_LIMIT)->map(self::startOf(...));

        return self::basedOn($file, $text, $contentHref);
    }

    /**
     * What every preview of the file holds: how it shows, its name, its text, its language and its address.
     *
     * @param  PreviewableUpload  $file
     * @param  Option<string>  $text
     * @param  string  $contentHref
     * @return self
     */
    private static function basedOn(PreviewableUpload $file, Option $text, string $contentHref): self
    {
        $type = FilePreviewType::of($file, $text);
        $language = CodeLanguage::ofExtension($file->fileExtension())->map(self::labelOf(...));
        $isShownAsFile = $type->isOneOf(FilePreviewType::Image, FilePreviewType::Pdf);

        return self::from([
            'type' => $type,
            'name' => $file->fileName(),
            'extension' => mb_strtoupper($file->fileExtension()),
            'text' => $text,
            'language' => $language,
            'contentHref' => Option::fromValue($contentHref)->filter(static fn (): bool => $isShownAsFile),
        ]);
    }

    /**
     * The language's name.
     */
    private static function labelOf(CodeLanguage $language): string
    {
        return $language->label();
    }

    /**
     * The first lines of a text, cut short when they are long.
     */
    private static function startOf(string $text): string
    {
        $lines = explode("\n", $text);
        $firstLines = array_slice($lines, 0, self::THUMBNAIL_LINE_LIMIT);
        $start = implode("\n", $firstLines);

        return mb_substr($start, 0, self::THUMBNAIL_LENGTH_LIMIT);
    }

    /**
     * The safe HTML of a Markdown file's text; none for a file of another type.
     *
     * @param  FilePreviewType  $type
     * @param  Option<string>  $text
     * @return Option<string>
     */
    private static function htmlOf(FilePreviewType $type, Option $text): Option
    {
        if ($type->isNot(FilePreviewType::Markdown)) {
            return None::create();
        }

        return $text->map(SafeMarkdown::htmlOf(...));
    }

    /**
     * Why the file shows nothing: it has no preview, it is too large or its copy is gone; none for a file that shows.
     *
     * @param  FilePreviewType  $type
     * @param  PreviewableUpload  $file
     * @return Option<PageNoticeData>
     */
    private static function noticeOf(FilePreviewType $type, PreviewableUpload $file): Option
    {
        return match ($type) {
            FilePreviewType::None => new Some(self::noPreviewNotice($file)),
            FilePreviewType::TooLarge => new Some(self::tooLargeNotice($file)),
            FilePreviewType::Missing => new Some(self::missingNotice()),
            default => None::create(),
        };
    }

    /**
     * The notice of a kind of file that has no preview, with its type and size.
     */
    private static function noPreviewNotice(PreviewableUpload $file): PageNoticeData
    {
        $typeLabel = FilePreviewType::labelOf($file);
        $size = Number::fileSize($file->fileSize());
        $title = __('chat.file_preview.notice.none_title');

        $text = __('chat.file_preview.notice.none_text', [
            'type' => $typeLabel,
            'size' => $size,
        ]);

        return PageNoticeData::of(Icon::File, $title, $text);
    }

    /**
     * The notice of a file too large to preview, with its name and size.
     */
    private static function tooLargeNotice(PreviewableUpload $file): PageNoticeData
    {
        $size = Number::fileSize($file->fileSize());
        $title = __('chat.file_preview.notice.too_large_title');

        $text = __('chat.file_preview.notice.too_large_text', [
            'name' => $file->fileName(),
            'size' => $size,
        ]);

        return PageNoticeData::of(Icon::File, $title, $text);
    }

    /**
     * The notice of a file whose copy is gone.
     */
    private static function missingNotice(): PageNoticeData
    {
        $title = __('chat.file_preview.notice.missing_title');
        $text = __('chat.file_preview.notice.missing_text');

        return PageNoticeData::of(Icon::File, $title, $text);
    }
}
