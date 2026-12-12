<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The API of the test domains, which nothing outside them uses.
 */
final readonly class TestDomainApi implements DomainApi {}
