<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * The one way into a domain from outside it. Every domain declares exactly one, also when it offers nothing yet.
 */
interface DomainApi extends ResourceStore {}
