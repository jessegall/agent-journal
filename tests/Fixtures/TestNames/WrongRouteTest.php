<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use Tests\Support\Entries\Attributes\TestsRoute;

#[TestsRoute('GET', 'integrations.list')]
final class WrongRouteTest {}
