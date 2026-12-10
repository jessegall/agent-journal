<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use Domain\Problems\Commands\RecordBrowserErrors\RecordBrowserErrorsCommand;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;

/**
 * The errors one tab reports at once, newest first.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class BrowserErrorReport extends Dto
{
    /**
     * The most errors one report holds, as many as a tab keeps.
     */
    public const int ERROR_LIMIT = 25;

    /**
     * @param  list<BrowserError>  $errors
     */
    public function __construct(
        #[Required, Min(1), Max(self::ERROR_LIMIT), DataCollectionOf(BrowserError::class)]
        public readonly array $errors,
    ) {}

    public function command(): RecordBrowserErrorsCommand
    {
        return new RecordBrowserErrorsCommand($this->errors);
    }
}
