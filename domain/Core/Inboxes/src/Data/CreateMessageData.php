<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Sessions\Attributes\WithoutKey;
use Domain\Core\Inboxes\Attributes\UploadedFiles;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\RequiredWithout;

/**
 * What a new message is written with: its body, which may be empty when files come with it.
 */
final class CreateMessageData extends CommandData
{
    /**
     * The most characters the body of a message holds.
     */
    public const int BODY_LENGTH_LIMIT = 20_000;

    /**
     * @param  string  $body
     * @param  list<UploadedFile>  $files  the files sent with it, stored as uploads of the inbox first
     * @param  bool  $requestsAnswer  whether the author needs a reply to this message
     */
    public function __construct(
        #[RequiredWithout('files'), Max(self::BODY_LENGTH_LIMIT), WithoutKey]
        public readonly string $body,
        #[ChildValue]
        #[UploadedFiles]
        public readonly array $files = [],
        public readonly bool $requestsAnswer = false,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $body
     * @param  UploadedFile|list<UploadedFile>  ...$files
     * @return static
     */
    public static function new(string $body, UploadedFile|array ...$files): static
    {
        return self::validateAndCreate([
            'body' => $body,
            'files' => ArgumentReader::itemsOf($files),
        ]);
    }
}
