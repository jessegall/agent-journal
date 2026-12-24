<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Sharing a record refused, with the refusal code a caller answers by.
 */
final class ShareRefused extends DomainRefusal
{
    /**
     * For a record that belongs to nobody, such as a project, which every agent finds already.
     */
    public static function foundByAll(string $record): self
    {
        return new self('share.found_by_all', __('core.engine.records.share_refused.found_by_all', ['record' => $record]));
    }

    /**
     * For a record the actor has not made and that none of its subagents made.
     */
    public static function notYours(string $record): self
    {
        return new self('share.not_yours', __('core.engine.records.share_refused.not_yours', ['record' => $record]));
    }
}
