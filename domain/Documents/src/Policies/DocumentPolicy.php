<?php

declare(strict_types=1);

namespace Domain\Documents\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A document belongs to the actor that wrote it.
 */
final readonly class DocumentPolicy extends OwnedRecordPolicy {}
