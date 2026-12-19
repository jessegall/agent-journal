<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\CodeLanguage;
use Domain\Core\Inboxes\Contracts\PreviewableUpload;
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
     * The markdown mime type.
     */
    private const string MARKDOWN_MIME_TYPE = 'text/markdown';

    /**
     * The extensions of Markdown files.
     */
    private const array MARKDOWN_EXTENSIONS = ['md', 'markdown'];

    /**
     * How the file shows, from whether it is stored, its type, its name and whether its text was read.
     *
     * @param  PreviewableUpload  $file
     * @param  Option<string>  $text
     * @return self
     */
    public static function of(PreviewableUpload $file, Option $text = new None()): self
    {
        $language = CodeLanguage::ofExtension($file->fileExtension());

        return match (true) {
            ! $file->isStored() => self::Missing,
            $file->isImage() => self::Image,
            $file->isPdf() => self::Pdf,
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
    public static function labelOf(PreviewableUpload $file): string
    {
        $extension = mb_strtoupper($file->fileExtension());
        $language = CodeLanguage::ofExtension($file->fileExtension());

        return match (true) {
            $file->isImage() => __('chat.file_preview.type.image', ['extension' => $extension]),
            $file->isPdf() => __('chat.file_preview.type.pdf'),
            self::isMarkdown($file) => __('chat.file_preview.type.markdown'),
            $language->isDefined() => $language->get()->label(),
            $file->isText() => __('chat.file_preview.type.text'),
            Option::fromValue($extension)->isEmpty() => __('chat.file_preview.type.unknown'),
            default => __('chat.file_preview.type.other', ['extension' => $extension]),
        };
    }

    /**
     * Whether the file is Markdown, by its type or by its extension.
     */
    private static function isMarkdown(PreviewableUpload $file): bool
    {
        $hasMarkdownType = $file->mimeType() === self::MARKDOWN_MIME_TYPE;

        return $hasMarkdownType || in_array($file->fileExtension(), self::MARKDOWN_EXTENSIONS, true);
    }
}
