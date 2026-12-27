<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Publishing\Dto\PublicationPath;

/**
 * A file the journal gives an agent.
 */
interface AgentFile
{
    /**
     * The folder and the name the file gets.
     */
    public function destination(): PublicationPath;

    /**
     * The exact text of the file.
     */
    public function contents(): string;
}
