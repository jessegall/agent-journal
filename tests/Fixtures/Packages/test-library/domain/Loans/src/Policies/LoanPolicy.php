<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A loan belongs to the actor that created it.
 */
final readonly class LoanPolicy extends OwnedRecordPolicy {}
