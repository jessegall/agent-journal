<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

/**
 * The file a new upload stores.
 */
final class CreateUploadData extends Data
{
    public function __construct(
        public readonly UploadedFile $file,
    ) {}
}
