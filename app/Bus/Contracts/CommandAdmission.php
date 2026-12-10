<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Access\Dtos\AccessDecision;

interface CommandAdmission
{
    /**
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command): AccessDecision;
}
