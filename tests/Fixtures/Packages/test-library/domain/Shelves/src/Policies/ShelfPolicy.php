<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A shelf belongs to the actor that created it.
 */
final readonly class ShelfPolicy extends OwnedRecordPolicy {}
