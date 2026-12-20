<?php

declare(strict_types=1);

namespace App\Http\Screens\Exceptions;

use App\Http\Screens\Attributes\ChildScreen;
use LogicException;

/**
 * A domain registered a page that cannot be the child of another page.
 */
final class ChildScreenRefused extends LogicException
{
    /**
     * The child extends no page, so it has no place to show.
     */
    public static function withoutParent(string $child): self
    {
        return new self("{$child} is registered as a child screen but extends no page it belongs to.");
    }

    /**
     * Two children of one page use the same key, so the key no longer names one of them.
     *
     * @param  class-string  $registered
     * @param  class-string  $added
     * @return self
     */
    public static function sameKey(string $registered, string $added): self
    {
        $key = ChildScreen::of($added)->key;

        return new self("{$added} uses the key {$key}, which {$registered} uses beside it already.");
    }
}
