<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\DropAbandonedReviews;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Models\SharedCopy;

#[Handles(DropAbandonedReviewsCommand::class)]
final readonly class DropAbandonedReviewsHandler extends CommandHandler
{
    /**
     * Deletes a bounded number of them.
     */
    public function handle(DropAbandonedReviewsCommand $command): void
    {
        SharedCopy::dropAbandoned();
    }
}
