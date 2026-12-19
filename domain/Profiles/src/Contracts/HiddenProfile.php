<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Drivers\Enums\ToolType;

/**
 * A profile a part of the journal brings for its own agent, which no user sees or chooses.
 */
interface HiddenProfile
{
    /**
     * The key the profile is found by, such as scripts.script-editor.
     */
    public function key(): string;

    /**
     * Its name.
     */
    public function name(): string;

    /**
     * The instructions of its agent.
     */
    public function brief(): string;

    /**
     * What the tools of the agent's own program may do.
     *
     * @return list<ToolType>
     */
    public function tools(): array;

    /**
     * The journal tools its agent may use, beside those every agent has.
     *
     * @return list<string>
     */
    public function journalTools(): array;
}
