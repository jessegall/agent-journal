<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Contracts\Domain;

/**
 * The domain a switch is for: its name, whether the journal cannot run without it, and every domain it requires,
 * followed through.
 */
final class SwitchedDomain extends JournalDto
{
    /**
     * @param  string  $label
     * @param  bool  $isCore
     * @param  list<class-string<Domain>>  $required
     * @param  list<string>  $runningWork
     */
    public function __construct(
        public readonly string $label,
        public readonly bool $isCore,
        public readonly array $required,
        public readonly array $runningWork,
    ) {}
}
