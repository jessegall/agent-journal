<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\ReviewTime;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an owner of the journal approved for the reviews of a project's plugin: the account, model and effort of the
 * agent, how long it may take, and the revision of the grant it holds for.
 */
final class ReviewConsentData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
        public readonly ReviewTime $time,
        public readonly int $grantRevision,
    ) {}
}
