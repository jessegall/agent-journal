<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A listener that gets every message and does something for some of them only.
 */
interface SelectiveListener
{
    /**
     * Whether it does anything for events of this class.
     *
     * @param  class-string<BusMessage>  $event
     * @return bool
     */
    public function actsOn(string $event): bool;
}
