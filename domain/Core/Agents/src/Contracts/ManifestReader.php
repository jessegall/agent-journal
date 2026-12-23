<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Reads the commands one type of manifest declares for the people who work on a project.
 */
interface ManifestReader
{
    /**
     * The name of the file, such as package.json.
     */
    public function fileName(): string;

    /**
     * The commands, each as one runs it in the project; none for a text that cannot be read.
     *
     * @param  string  $text
     * @return list<string>
     */
    public function commandsIn(string $text): array;
}
