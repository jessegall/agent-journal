<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Reads the commands a manifest declares in the form users run them.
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
