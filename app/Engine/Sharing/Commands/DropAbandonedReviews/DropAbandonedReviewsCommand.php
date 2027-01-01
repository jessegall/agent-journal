<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\DropAbandonedReviews;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Deletes the reviews nobody approved in time.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class DropAbandonedReviewsCommand extends Command {}
