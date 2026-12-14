<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Enums\PublicationMode;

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

    /**
     * When the file is published.
     */
    public function publicationMode(): PublicationMode;
}
