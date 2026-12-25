<?php

declare(strict_types=1);

namespace Domain\Skills\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A skill belongs to the actor that wrote it.
 */
final readonly class SkillPolicy extends OwnedRecordPolicy {}
