<?php

declare(strict_types=1);

namespace App\Http\Screens\Exceptions;

use App\Http\Screens\Contracts\ChildScreen;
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
     * The child is not a page with a key, a label, a route and a position.
     */
    public static function notChildScreen(string $child): self
    {
        return new self("{$child} is registered as a child screen but does not implement ChildScreen.");
    }

    /**
     * Two children of one page use the same key, so the key no longer names one of them.
     *
     * @param  class-string<ChildScreen>  $registered
     * @param  class-string<ChildScreen>  $added
     * @return self
     */
    public static function sameKey(string $registered, string $added): self
    {
        $key = $added::key();

        return new self("{$added} uses the key {$key}, which {$registered} uses beside it already.");
    }
}
