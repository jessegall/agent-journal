<?php

declare(strict_types=1);

namespace Domain\Books\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A book with its chapters belongs to the actor that wrote it.
 */
final readonly class BookPolicy extends OwnedRecordPolicy {}
