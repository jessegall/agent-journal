<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use Illuminate\Http\UploadedFile;

/**
 * The file a new upload stores.
 */
final class CreateUploadData extends CommandData
{
    public function __construct(
        public readonly UploadedFile $file,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(UploadedFile $file): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
