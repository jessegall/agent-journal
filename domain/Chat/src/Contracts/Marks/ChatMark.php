<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts\Marks;

use App\Deprecated\Bus\Contracts\Events\Listener;
use Domain\Chat\Dtos\MarkChange;

/**
 * A chat mark one committed fact makes: it listens to the fact and gives the changes it brings to the chats the fact names.
 *
 * @deprecated
 */
interface ChatMark extends Listener
{
    /**
     * @return iterable<MarkChange>
     */
    public function changes(): iterable;
}
