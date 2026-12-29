<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use Domain\Profiles\Data\ProfileAccessData;

/**
 * A profile another domain describes: its name, the instructions of its agents and what they may use.
 */
interface NewProfile
{
    /**
     * The name it goes by.
     */
    public function name(): string;

    /**
     * The instructions of its agents.
     */
    public function brief(): string;

    /**
     * What its agents may use. The journal tools every agent has need no mention.
     */
    public function access(): ProfileAccessData;
}
