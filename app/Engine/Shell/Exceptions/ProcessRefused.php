<?php

declare(strict_types=1);

namespace App\Engine\Shell\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A change to a process refused, with the refusal code a caller answers by.
 */
final class ProcessRefused extends DomainRefusal
{
    /**
     * Refuses a process that has ended already.
     */
    public static function finished(string $processId): self
    {
        return new self('process.finished', __('core.engine.shell.process_refused.finished', ['process_id' => $processId]));
    }

    /**
     * Refuses a background process of an agent the journal runs no container for.
     */
    public static function noContainer(): self
    {
        return new self('process.no_container', __('core.engine.shell.process_refused.no_container'));
    }
}
