<?php

declare(strict_types=1);

namespace Domain\Plans\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A plan with its phases belongs to the actor that wrote it.
 */
final readonly class PlanPolicy extends OwnedRecordPolicy {}
