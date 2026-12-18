<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PreviewableFile;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a file shows in its preview: as Markdown, text, code, an image or a PDF, or with a notice that it has no preview,
 * is too large to preview or is no longer stored.
 */
#[TypeScript]
enum FilePreviewType: string
{
    use ComparesSelf;
    case Markdown = 'markdown';
    case Text = 'text';
    case Code = 'code';
    case Image = 'image';
    case Pdf = 'pdf';
    case None = 'none';
    case TooLarge = 'too-large';
    case Missing = 'missing';

    /**
     * The start of the MIME type of every image.
     */
    public const string IMAGE_MIME_PREFIX = 'image/';

    /**
     * The pdf mime type.
     */
    private const string PDF_MIME_TYPE = 'application/pdf';

    /**
     * The markdown mime type.
     */
    private const string MARKDOWN_MIME_TYPE = 'text/markdown';

    /**
     * The extensions of Markdown files.
     */
    private const array MARKDOWN_EXTENSIONS = [
        'md',
        'markdown',
    ];

    /**
     * How the file shows, from whether it is stored, its type, its name and whether its text was read.
     *
     * @param  PreviewableFile  $file
     * @param  Option<string>  $text
     * @return self
     */
    public static function of(PreviewableFile $file, Option $text = new None()): self
    {
        $mimeType = $file->mimeType();
        $language = CodeLanguage::ofExtension($file->fileExtension());

        return match (true) {
            ! $file->isStored() => self::Missing,
            self::isImage($mimeType) => self::Image,
            self::isPdf($mimeType) => self::Pdf,
            ! $file->isText() => self::None,
            $text->isEmpty() => self::TooLarge,
            self::isMarkdown($file) => self::Markdown,
            $language->isDefined() => self::Code,
            default => self::Text,
        };
    }

    /**
     * What the file is in a few words, such as PNG image or PHP, from its type and its name.
     */
    public static function labelOf(PreviewableFile $file): string
    {
        $mimeType = $file->mimeType();
        $extension = mb_strtoupper($file->fileExtension());
        $language = CodeLanguage::ofExtension($file->fileExtension());

        return match (true) {
            self::isImage($mimeType) => __('core.file_preview.type.image', ['extension' => $extension]),
            self::isPdf($mimeType) => __('core.file_preview.type.pdf'),
            self::isMarkdown($file) => __('core.file_preview.type.markdown'),
            $language->isDefined() => $language->get()->label(),
            $file->isText() => __('core.file_preview.type.text'),
            Option::fromValue($extension)->isEmpty() => __('core.file_preview.type.unknown'),
            default => __('core.file_preview.type.other', ['extension' => $extension]),
        };
    }

    /**
     * Whether a file of the MIME type is an image, an SVG drawing too.
     */
    public static function isImage(string $mimeType): bool
    {
        return str_starts_with($mimeType, self::IMAGE_MIME_PREFIX);
    }

    /**
     * Whether a file of the MIME type is a PDF.
     */
    public static function isPdf(string $mimeType): bool
    {
        return $mimeType === self::PDF_MIME_TYPE;
    }

    /**
     * Whether the file is Markdown, by its type or by its extension.
     */
    private static function isMarkdown(PreviewableFile $file): bool
    {
        $hasMarkdownType = $file->mimeType() === self::MARKDOWN_MIME_TYPE;

        return $hasMarkdownType || in_array($file->fileExtension(), self::MARKDOWN_EXTENSIONS, true);
    }
}
