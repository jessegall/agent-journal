<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Machine\Contracts\MachineFileSource;
use App\Engine\Options\Option;

/**
 * The files and folders a provider works with: its own, those of a project and those it keeps.
 */
abstract readonly class ProviderFiles implements MachineFileSource
{
    /**
     * @param  string  $provider  the key of the provider
     */
    public function __construct(protected string $provider) {}

    /**
     * The folder of the files the provider's agent image is built with.
     */
    abstract public function resourceFolder(): string;

    /**
     * The guide paths and copy rules this driver contributes to project copies.
     */
    public function projectGuidesFile(): string
    {
        return $this->terminalFolder()."/lib/project-guides/{$this->provider}.txt";
    }

    /**
     * The home folders this driver's tools need when working in local copies.
     *
     * @return list<string>
     */
    abstract public function homeCacheFolders(): array;

    /**
     * The folders in a run's own folder on the user's machine that its agent may open: where this driver saves its
     * output, and what it keeps there for it, such as its skills.
     *
     * @return list<string>
     */
    abstract public function openRunFolders(): array;

    /**
     * How many bytes of its instruction files the provider's driver reads; none when it reads them whole.
     *
     * @return Option<int>
     */
    final public function instructionByteLimit(): Option
    {
        return $this->instructionFiles()->maxBytes;
    }

    /**
     * The instruction files the provider's driver reads at a project's root, and how it reads them.
     */
    abstract public function instructionFiles(): InstructionFileFormat;

    /**
     * The folders of a project the provider's driver finds the project's own skills in.
     *
     * @return list<string>
     */
    abstract public function skillFolders(): array;

    /**
     * Where the provider's driver keeps its sessions' transcripts, which a later run resumes from.
     */
    abstract public function sessionsPathInContainer(): string;
}
