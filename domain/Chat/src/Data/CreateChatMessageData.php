<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a chat message is written with: its body and the files sent with it.
 */
final class CreateChatMessageData extends JournalData
{
    /**
     * @param  string  $body
     * @param  list<UploadedFile>  $files
     */
    public function __construct(
        #[Max(20000)]
        public readonly string $body,
        public readonly array $files = [],
    ) {}
}
