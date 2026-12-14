<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\CodeLanguage;
use App\Http\Enums\FilePreviewType;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The filters of a list of files: every file, the images, the documents, the code, or the files that are none of these.
 */
enum FileFilter: string implements ListFilter
{
    use ComparesSelf;
    case All = '';
    case Images = 'images';
    case Documents = 'documents';
    case Code = 'code';
    case Other = 'other';

    /**
     * The extensions of the files read as documents.
     */
    private const array DOCUMENT_EXTENSIONS = [
        'md',
        'markdown',
        'txt',
        'pdf',
        'doc',
        'docx',
        'odt',
        'rtf',
        'csv',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('inboxes.filters.file.label.all'),
            self::Images => __('inboxes.filters.file.label.images'),
            self::Documents => __('inboxes.filters.file.label.documents'),
            self::Code => __('inboxes.filters.file.label.code'),
            self::Other => __('inboxes.filters.file.label.other'),
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Images => $query->scopes(['withMimeTypePrefix' => [FilePreviewType::IMAGE_MIME_PREFIX]]),
            self::Documents => $query->scopes(['withExtensions' => [self::DOCUMENT_EXTENSIONS]]),
            self::Code => $query->scopes(['withExtensions' => [CodeLanguage::extensionsOfAll()]]),
            self::Other => $query->scopes(self::remainingScopes()),
        };
    }

    /**
     * The scopes that limit a query to the files that are no image, no document and no code.
     *
     * @return array<string, list<mixed>>
     */
    private static function remainingScopes(): array
    {
        $extensions = [
            ...self::DOCUMENT_EXTENSIONS,
            ...CodeLanguage::extensionsOfAll(),
        ];

        return [
            'withoutTypes' => [
                FilePreviewType::IMAGE_MIME_PREFIX,
                $extensions,
            ],
        ];
    }
}
