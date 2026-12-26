<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Subagents;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What one hook payload says about a native child: its identity, its kind, the driver's session and whether it started.
 */
final class NativeSubagentSighting extends JournalDto
{
    /**
     * @param  string  $occurrence
     * @param  string  $session
     * @param  bool  $isStarted
     * @param  Option<string>  $name  the kind of child the driver named; none when it named none
     */
    public function __construct(
        public readonly string $occurrence,
        public readonly string $session,
        public readonly bool $isStarted,
        public readonly Option $name = new None(),
    ) {}

    /**
     * Which child was seen.
     */
    public function identity(): NativeSubagentIdentity
    {
        return new NativeSubagentIdentity($this->occurrence, $this->session);
    }

    /**
     * The digest of the driver's session the child ran in.
     */
    public function sessionDigest(): string
    {
        return hash('sha256', $this->session);
    }
}
