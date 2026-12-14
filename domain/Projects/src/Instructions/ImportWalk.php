<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Dtos\InstructionFileFormat;

/**
 * Where an expansion of imports stands: whose folder, the program's format and import prefix, and the files imported on
 * the way here, the first one first.
 */
final readonly class ImportWalk
{
    /**
     * @param  Actor  $actor
     * @param  InstructionFileFormat  $format
     * @param  string  $prefix
     * @param  non-empty-list<string>  $chain
     */
    public function __construct(
        public Actor $actor,
        public InstructionFileFormat $format,
        public string $prefix,
        public array $chain,
    ) {}

    /**
     * The folder of the file being expanded, from the project's root; empty for the root itself.
     */
    public function currentFolder(): string
    {
        $current = $this->chain[array_key_last($this->chain)];
        $folder = dirname($current);

        if ($folder === '.') {
            return '';
        }

        return $folder;
    }

    /**
     * The walk one import deeper.
     */
    public function into(string $path): self
    {
        return clone ($this, ['chain' => [...$this->chain, $path]]);
    }
}
