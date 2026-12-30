<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the components of a design system, with the group and the words its query names.
 */
#[Scoped]
final class SystemComponentsRequest extends SystemRequest
{
    private const int WORDS_LIMIT = 80;

    /**
     * The group asked for; empty for all of them.
     */
    public function group(): string
    {
        return mb_substr(trim($this->string('group')->value()), 0, self::WORDS_LIMIT);
    }

    /**
     * The words to find; empty for no search.
     */
    public function search(): string
    {
        return mb_substr(trim($this->string('search')->value()), 0, self::WORDS_LIMIT);
    }
}
