<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelWrites\Models;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * The event the foreign writer sends from inside the model.
 */
final readonly class ForeignWriterChanged implements Event
{
}
