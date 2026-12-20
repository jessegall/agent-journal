<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bindings\Plans;

use App\Engine\Search\Contracts\SearchableRecord;
use Tests\Fixtures\Bindings\Tasks\Contracts\TaskResolver;

abstract class PlanParser implements SearchableRecord, TaskResolver {}
