<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Illuminate\Http\UploadedFile;

/**
 * The file a new upload stores.
 */
final class CreateUploadData extends JournalData
{
    public function __construct(
        public readonly UploadedFile $file,
    ) {}
}
