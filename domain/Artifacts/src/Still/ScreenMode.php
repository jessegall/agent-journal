<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What a screen is written for: looked at as it stands, or played with its scripts.
 */
enum ScreenMode
{
    case Still;
    case Playing;

    /**
     * The playing file of a public copy, which names no record of the journal.
     */
    case Published;

    /**
     * Whether the screen keeps its own scripts and the attributes that run one.
     */
    public function keepsScripts(): bool
    {
        return $this !== self::Still;
    }

    /**
     * Whether a field of the screen is only read, not changed.
     */
    public function namesArtifacts(): bool
    {
        return $this === self::Playing;
    }

    /**
     * Whether the fields of a screen are only read.
     */
    public function holdsFields(): bool
    {
        return $this === self::Still;
    }
}
