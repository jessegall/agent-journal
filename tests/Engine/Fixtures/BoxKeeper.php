<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;

/**
 * A kind of actor a command of the test domain asks for.
 */
interface BoxKeeper extends Actor {}
