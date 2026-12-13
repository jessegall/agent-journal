<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The folder of the owner's server the agents' Docker is to be given, as its full path.
 */
final class RequestFolderAccessData extends JournalData
{
    public function __construct(
        #[Max(1000), Regex('~^/[^"\\\\\\x00-\\x1f]+$~')]
        public readonly string $folder,
    ) {}
}
