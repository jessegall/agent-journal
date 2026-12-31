<?php

declare(strict_types=1);

namespace Domain\Metrics\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A metric and its numbers belong to the actor that started it.
 */
final readonly class MetricPolicy extends OwnedRecordPolicy {}
