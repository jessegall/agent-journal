<?php

declare(strict_types=1);

namespace Domain\Toolkits\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * An image belongs to the actor that made it; every agent works with it.
 */
final readonly class ToolkitImagePolicy extends OwnedRecordPolicy {}
