<?php

declare(strict_types=1);

namespace Domain\Instructions\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * Only a user changes a shipped piece of instructions.
 */
final readonly class ShippedInstructionPolicy extends OwnedRecordPolicy {}
