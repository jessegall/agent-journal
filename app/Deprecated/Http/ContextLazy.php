<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Dtos\LiveListenerList;
use Closure;
use Inertia\AlwaysProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Support\Lazy\ConditionalLazy;

/**
 * A field of the app context that becomes the Inertia prop it needs when the context is turned into page props.
 *
 * @deprecated
 */
final class ContextLazy extends ConditionalLazy
{
    /**
     * A prop sent on every visit, partial reloads included.
     */
    public static function always(Closure $read): self
    {
        return new self(fn () => true, fn () => new AlwaysProp($read));
    }

    /**
     * A prop sent on every visit, partial reloads included, and read again when one of the events arrives: the very
     * prop a partial visit discovers is the one marked.
     */
    public static function liveAlways(Closure $read, LiveListenerList $listeners): self
    {
        return new self(fn () => true, fn () => self::markedEveryVisit($read, $listeners));
    }

    /**
     * A stable prop kept by the browser across visits.
     */
    public static function once(Closure $read, string $key): self
    {
        return new self(fn () => true, fn () => new OnceProp($read)->as($key));
    }

    /**
     * A prop read on a full visit, or on a partial reload that names it.
     */
    public static function value(Closure $read): self
    {
        return new self(fn () => true, fn () => $read);
    }

    public static function resolved(LiveProp|Closure $value): self
    {
        return new self(fn () => true, fn () => $value);
    }

    /**
     * A prop sent only when a partial reload asks for it by name, never with the page.
     */
    public static function optional(Closure $read): self
    {
        return new self(fn () => true, fn () => new OptionalProp($read));
    }

    /**
     * A prop read on a full visit or a partial reload that names it, and read again when one of the events arrives.
     */
    public static function live(Closure $read, LiveListenerList $listeners): self
    {
        return new self(fn () => true, fn () => new LiveProp($read, $listeners->events, $listeners->channel));
    }

    private static function markedEveryVisit(Closure $read, LiveListenerList $listeners): AlwaysProp
    {
        $everyVisit = new AlwaysProp($read);
        $listeners->mark($everyVisit);

        return $everyVisit;
    }
}
