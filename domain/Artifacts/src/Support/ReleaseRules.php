<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

/**
 * The number of the writers of a public copy as they are now: the private one, whose screens a copy is made of, and the
 * stricter public one.
 */
final readonly class ReleaseRules
{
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
