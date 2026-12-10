<?php

declare(strict_types=1);

namespace App\Agents\Contracts\Events;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\States\Data\StackTarget;
use App\Support\Data\RecordIdentity;

/**
 * @deprecated
 */
interface PushesWork extends RepliedAtOnce
{
    public StackTarget $target { get; }

    /**
     * The subject the work it places must name.
     */
    public function requiredSubject(): RecordIdentity;
}
