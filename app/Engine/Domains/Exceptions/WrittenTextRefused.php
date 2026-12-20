<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change of a written text is refused.
 */
final class WrittenTextRefused extends DomainRefusal
{
    /**
     * The refusal for words written on a version somebody changed since.
     */
    public static function changed(string $title): self
    {
        return new self('text.changed', __('core.written_text.refused.changed', ['title' => $title]));
    }

    /**
     * The refusal for publishing a draft that has no title.
     */
    public static function withoutTitle(): self
    {
        return new self('text.without_title', __('core.written_text.refused.without_title'));
    }
}
