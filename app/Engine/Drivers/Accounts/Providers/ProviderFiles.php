<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Machine\Contracts\MachineFileSource;
use App\Engine\Options\Option;

/**
 * The files and folders a provider works with: its own, those of a project and those it keeps.
 */
abstract readonly class ProviderFiles implements MachineFileSource
{
    /**
     * The journal's scripts in the agent image, each without the start of its name.
     */
    private const array SCRIPTS = [
        'check-program',
        'command-executor',
        'container-sweep',
        'docker-door',
        'file-report',
        'git-credential',
        'hook',
        'hook-check',
        'line-reporter',
        'process',
        'process-stop',
        'provider',
        'provider-attach',
        'provider-keep',
        'trust-folder',
    ];

    /**
     * The programs the journal's scripts run on.
     */
    private const array PROGRAMS = ['sh', 'dash', 'jq', 'curl', 'socat', 'setsid', 'env'];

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
     * What of the agent image decides whether the journal's rules are asked, which nothing built on top may change.
     */
    public function sealPaths(): SealPaths
    {
        $scripts = array_map(static fn (string $name): string => "/usr/local/bin/journal-{$name}", self::SCRIPTS);

        // A program of the same name in an earlier folder of the PATH would run in place of one of these.
        $shadows = array_map(static fn (string $name): string => "/usr/local/bin/{$name}", self::PROGRAMS);

        // Packages put programs of their own in this folder, so only these names have to stay out of it.
        $systemShadows = array_map(static fn (string $name): string => "/usr/sbin/{$name}", self::PROGRAMS);

        return new SealPaths(
            restored: [
                ...$scripts,
                '/usr/local/share/journal/',
                '/etc/journal/',
                '/usr/bin/dash',
                '/usr/bin/jq',
                '/usr/bin/curl',
                '/usr/bin/socat',
                '/usr/bin/setsid',
                '/usr/bin/env',
            ],
            watched: [
                ...$shadows,
                ...$systemShadows,
                "/usr/local/bin/{$this->provider}",
                '/opt/provider/',
                '/usr/local/sbin/',
                '/usr/bin/sh',
                '/etc/ld.so.preload',
            ],
            folders: [
                '/usr',
                '/usr/bin',
                '/usr/sbin',
                '/usr/local',
                '/usr/local/bin',
                '/usr/local/share',
                '/etc',
                '/opt',
                '/bin',
            ],
        );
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
