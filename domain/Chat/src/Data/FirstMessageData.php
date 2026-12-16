<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The first message a new chat starts with: its body and the files given with it.
 */
final class FirstMessageData extends JournalData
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
