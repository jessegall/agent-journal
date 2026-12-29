<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Domains\RootModel;
use App\Engine\Search\Contracts\PrivateRecord;

/**
 * A private record that hangs on another one, and is closed to who may not see that one.
 *
 * @phpstan-require-extends RootModel
 */
interface HangingRecord extends PrivateRecord {}
