<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Documents domain for other domains: none, as no other domain uses any.
 */
final readonly class DocumentsApi implements DomainApi {}
