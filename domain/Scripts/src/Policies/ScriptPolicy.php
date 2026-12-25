<?php

declare(strict_types=1);

namespace Domain\Scripts\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A script with its test runs belongs to the actor that wrote it.
 */
final readonly class ScriptPolicy extends OwnedRecordPolicy {}
