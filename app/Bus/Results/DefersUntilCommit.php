<?php

declare(strict_types=1);

namespace App\Bus\Results;

trait DefersUntilCommit
{
    final public function afterCommit(): AfterCommit
    {
        return new AfterCommit($this);
    }
}
