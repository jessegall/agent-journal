<?php

declare(strict_types=1);

namespace App\States\Contracts\Work;

use App\Bus\Contracts\Command;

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
