<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\ChildValue;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new message is written with: its body.
 */
final class CreateMessageData extends JournalData
{
    /**
     * @param  string  $body
     * @param  list<UploadedFile>  $files  the files sent with it, stored as uploads of the inbox first
     */
    public function __construct(
        #[Max(20000)]
        public readonly string $body,
        #[ChildValue]
        public readonly array $files = [],
    ) {}
}
