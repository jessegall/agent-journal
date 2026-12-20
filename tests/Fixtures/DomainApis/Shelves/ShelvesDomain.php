<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainApis\Shelves;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\DomainApi;

abstract class ShelvesDomain implements Domain {}

final readonly class ShelvesApi implements DomainApi {}
