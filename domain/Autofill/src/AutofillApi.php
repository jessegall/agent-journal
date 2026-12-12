<?php

declare(strict_types=1);

namespace Domain\Autofill;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The one way into the Autofill domain from outside it, which offers nothing yet.
 */
final readonly class AutofillApi implements DomainApi {}
