<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

/**
 * A profile a part of the journal brings for its own agent, which no user sees or chooses.
 */
interface HiddenProfile extends NewProfile
{
    /**
     * The key the profile is found by, such as scripts.script-editor.
     */
    public function key(): string;
}
