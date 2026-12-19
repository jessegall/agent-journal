<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Comments domain for other domains: none, as no other domain uses any.
 */
final readonly class CommentsApi implements DomainApi {}
