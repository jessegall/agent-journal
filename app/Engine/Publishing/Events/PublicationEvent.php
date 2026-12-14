<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of the files the journal gives an agent, such as a new version.
 */
interface PublicationEvent extends BusMessage {}
