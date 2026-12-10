<?php

declare(strict_types=1);

namespace App\States\Contracts\Work;

use App\States\Exceptions\IncomingWorkRepeated;

/**
 * Where Core and domains register the incoming work every hook accepts, in order.
 *
 * @deprecated
 */
interface IncomingWorkRegistry
{
    /**
     * @param  class-string<IncomingWork>  $workClass
     *
     * @throws IncomingWorkRepeated
     */
    public function register(string $workClass): void;
}
