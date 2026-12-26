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
        return new self('share.found_by_all', __('core.engine.records.share_refused.found_by_all', [
            'record' => $record,
        ]));
    }

    /**
     * For a record inside another one, such as a page of a book, which is shared with the whole of it.
     */
    public static function insideAnother(string $record): self
    {
        return new self('share.inside_another', __('core.engine.records.share_refused.inside_another', [
            'record' => $record,
        ]));
    }

    /**
     * For a name no agent goes by.
     */
    public static function unknownAudience(string $name): self
    {
        return new self('share.unknown_audience', __('core.engine.records.share_refused.unknown_audience', [
            'name' => $name,
        ]));
    }

    /**
     * For an actor that shares with its project while it works in none.
     */
    public static function outsideProject(): self
    {
        return new self('share.outside_project', __('core.engine.records.share_refused.outside_project'));
    }

    /**
     * For a record the actor has not made and that none of the agents below it made.
     */
    public static function notYours(string $record): self
    {
        return new self('share.not_yours', __('core.engine.records.share_refused.not_yours', ['record' => $record]));
    }
}
