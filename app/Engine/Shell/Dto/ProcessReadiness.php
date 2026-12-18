<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * Why a process cannot start for the actor now, as the launcher of its run's driver found it; none when it can.
 */
final class ProcessReadiness extends JournalDto
{
    /**
     * @param  Option<string>  $refusal
     */
    public function __construct(public readonly Option $refusal) {}
}
