<?php

declare(strict_types=1);

namespace App\Bus\Enums;

/**
 * Where a handler's part stands: yielded while it runs, returned at its end, the business result inside a
 * HandlerAnswer, or work it declared with then() for the end of the attempt.
 */
enum AnswerSlot
{
    case Yielded;
    case Returned;
    case Business;
    case Deferred;
}
