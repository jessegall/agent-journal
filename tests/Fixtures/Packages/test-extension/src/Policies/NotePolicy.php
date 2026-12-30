<?php

declare(strict_types=1);

namespace Domain\TestExtension\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A note belongs to the actor that wrote it.
 */
final readonly class NotePolicy extends OwnedRecordPolicy {}
