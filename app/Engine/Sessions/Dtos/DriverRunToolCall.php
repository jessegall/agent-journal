<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use PhpOption\Option;

/**
 * A tool a run asked to use, with the hook call made when the tool finished; none while it has not finished.
 */
final class DriverRunToolCall extends JournalDto
{
    /**
     * @param  Option<DriverRunHookCallResource>  $finish
     */
    public function __construct(
        public readonly DriverRunHookCallResource $request,
        public readonly Option $finish,
    ) {}
}
