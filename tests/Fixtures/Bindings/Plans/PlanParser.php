<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bindings\Plans;

use App\Engine\Search\Contracts\SearchProvider;
use Tests\Fixtures\Bindings\Tasks\Contracts\TaskResolver;

abstract class PlanParser implements SearchProvider, TaskResolver {}
