<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RequestProcessReview;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;

/**
 * Requests a review of a running background command from its agent: does it still work, or is it stuck?
 *
 * @extends Command<null>
 */
#[SerializedBy(Process::class)]
final readonly class RequestProcessReviewCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
