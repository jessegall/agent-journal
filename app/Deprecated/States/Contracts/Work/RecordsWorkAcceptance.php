<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Deprecated\Bus\Contracts\Command;

/**
 * @deprecated
 */
interface RecordsWorkAcceptance
{
    /**
     * @return Command<mixed>
     */
    public function onWorkAccepted(): Command;
}
