<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

/**
 * The number of the writers of a public copy as they are now: the private one, whose screens a copy is made of, and the
 * stricter public one.
 */
final readonly class ReleaseRules
{
    /**
     * The oldest copy a link may still show. Raise it by one only when a repair makes every copy made before unsafe.
     */
    public const int OLDEST_SAFE_COPY = 1;

    /**
     * The oldest playing file a link may still play. Raise it when a repair makes every one made before unsafe.
     */
    public const int OLDEST_SAFE_PLAY = 1;

    public function __construct(private StillRules $stills, private PublicStillRules $public) {}

    /**
     * The number that changes when a rule of a release does.
     */
    public function number(): string
    {
        return hash('sha256', $this->stills->number().':'.$this->public->number());
    }

    /**
     * The number of the private writer alone.
     */
    public function privateNumber(): string
    {
        return $this->stills->number();
    }
}
