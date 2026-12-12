<?php

declare(strict_types=1);

namespace Domain\Terminals;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The one way into the Terminals domain from outside it, which offers nothing yet.
 */
final readonly class TerminalsApi implements DomainApi {}
