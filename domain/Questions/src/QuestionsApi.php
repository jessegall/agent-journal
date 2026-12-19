<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Questions domain for other domains: none, as no other domain uses any.
 */
final readonly class QuestionsApi implements DomainApi {}
