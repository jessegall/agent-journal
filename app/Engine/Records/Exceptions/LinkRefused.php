<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A link refused, with the refusal code a caller answers by.
 */
final class LinkRefused extends DomainRefusal
{
    /**
     * Refuses a link between two records that are linked already.
     */
    public static function alreadyLinked(string $source, string $target): self
    {
        return new self('link.already_linked', __('core.engine.records.link_refused.already_linked', [
            'source' => $source,
            'target' => $target,
        ]));
    }

    /**
     * Refuses a link from a record to itself.
     */
    public static function toItself(string $record): self
    {
        return new self('link.to_itself', __('core.engine.records.link_refused.to_itself', ['record' => $record]));
    }
}
