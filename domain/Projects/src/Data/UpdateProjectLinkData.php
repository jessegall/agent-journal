<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What the link script reports: the one-time code it was started with, the folder it ran in and that folder's git
 * remote, when it has one.
 */
final class UpdateProjectLinkData extends JournalData
{
    public function __construct(
        public readonly string $code,
        #[Max(1000)]
        public readonly string $folder,
        #[Max(1000)]
        public readonly string|Optional $remote = new Optional(),
    ) {}
}
