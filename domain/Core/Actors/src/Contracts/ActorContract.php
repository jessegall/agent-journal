<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ApiRecord;

/**
 * An actor as other domains get it: its id and the name it goes by.
 */
interface ActorContract extends Actor, ApiRecord {}
