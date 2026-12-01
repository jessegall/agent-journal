<?php

declare(strict_types=1);

namespace App\Values;

use App\Agents\ContainerManifest;
use App\Agents\Values\PlanFile;
use App\Agents\Values\PlanStateFile;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Enums\RestartPolicy;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProcessType;
use App\Hosts\Protocol\Payloads\HostOpenPlanPayload;
use App\Hosts\Protocol\Payloads\HostRestartFilePayload;
use App\Terminals\Screens\RedactRule;

/**
 * How a host opens one process: its purpose, terminal or pipes, whether it is restarted, argv and environment, folder,
 * container and the files the host writes first into {folder:files}. Its folders are empty folders of its own,
 * {folder:<name>}, and each side socket in {folder:sockets} streams its bytes as output under its name.
 */
final readonly class HostProcessPlan
{
    /**
     * How many of its last log lines a container's exit carries and the most bytes of them, as a terminal's lines can
     * be a whole screen each, how long the host waits for a pipe's output to be read to its end before it reports the
     * exit, and the most bytes a pipe's spool keeps for a reattach.
     */
    private const int EXIT_LOG_LINES_LIMIT = 20;

    private const int EXIT_LOG_BYTES_LIMIT = 4096;

    private const int DRAIN_MS = 5_000;

    private const int SPOOL_BYTES_LIMIT = 16 * 1024 * 1024;

    /**
     * @param  list<string>  $argv
     * @param  list<string>  $environment
     * @param  list<PlanFile>  $files
     * @param  list<string>  $folders
     * @param  list<string>  $inherit
     * @param  list<string>  $sideSockets
     * @param  list<string>  $readFiles
     * @param  list<RedactRule>  $redactRules
     * @param  list<string>  $restartArgv
     * @param  list<string>  $keptFiles
     * @param  list<PlanStateFile>  $stateFiles
     */
    public function __construct(
        public HostProcessPurpose $purpose,
        public HostProcessType $type,
        public RestartPolicy $restart,
        public array $argv,
        public array $environment,
        public string $folder,
        public ContainerManifest|null $container = null,
        public int $columns = 120,
        public int $rows = 40,
        public array $files = [],
        public array $folders = [],
        public array $inherit = [],
        public array $sideSockets = [],
        /**
         * Files the host opens read-only for the process, handed over as its descriptors 3 on
         */
        public array $readFiles = [],
        /**
         * The screens of a terminal the host redacts before any frame of them leaves the machine.
         */
        public array $redactRules = [],
        /**
         * What a process the host restarts after a crash runs once its restart file exists, such as a resume.
         */
        public array $restartArgv = [],
        public HostRestartFilePayload|null $restartWhenFile = null,
        /**
         * The gate of the session the process runs for, which a run_limited instruction of that session closes; none for a
         * process of no session.
         */
        public string|null $gate = null,
        /**
         * The files a device keeps for its binding between two sessions, such as the driver's sign-in, each named
         * as the process sees it.
         */
        public array $keptFiles = [],
        /**
         * Fields the host merges into a driver's state file once the kept files are in place, before the process runs.
         */
        public array $stateFiles = [],
        /**
         * Whether the host sends the terminal's bytes from the first one, as a recording run asks.
         */
        public bool $isRawBytes = false,
        public bool $shouldMakeFolder = false,
    ) {}

    /**
     * The same plan asking the host for the terminal's bytes from the first one, as a recording keeps them.
     */
    public function askingRawBytes(): self
    {
        return new self(...[...get_object_vars($this), 'isRawBytes' => true]);
    }

    public function makingFolder(): self
    {
        return new self(...[...get_object_vars($this), 'shouldMakeFolder' => true]);
    }

    /**
     * The same plan under the gate of the session it runs for.
     */
    public function withGate(string $sessionId): self
    {
        return new self(...[...get_object_vars($this), 'gate' => $sessionId]);
    }

    /**
     * The same plan run in the container, in its working folder.
     */
    public function inContainer(ContainerManifest $container): self
    {
        return new self(...[...get_object_vars($this), 'container' => $container, 'folder' => $container->workdir]);
    }

    /**
     * The same plan with more variables in its environment, each as NAME=value.
     *
     * @param  list<string>  $environment
     */
    public function withEnvironment(array $environment): self
    {
        return new self(...[...get_object_vars($this), 'environment' => [...$this->environment, ...$environment]]);
    }

    /**
     * The same plan as its host runs it in its container: the container made whole, its command and environment as
     * the container takes them, with no restart command and no files of its own left for the host; the container's
     * init opens its read files.
     *
     * @param  list<string>  $command
     * @param  list<string>  $environment
     */
    public function asContained(ContainerManifest $container, array $command, array $environment): self
    {
        return new self(...[
            ...get_object_vars($this),
            'container' => $container,
            'argv' => $command,
            'environment' => $environment,
            'files' => [],
            'restartArgv' => [],
            'restartWhenFile' => null,
            'readFiles' => [],
        ]);
    }

    public function instructionType(): HostInstructionType
    {
        if ($this->container === null) {
            return HostInstructionType::OpenProcess;
        }

        return HostInstructionType::OpenContainer;
    }

    /**
     * The instruction's payload as the host reads it.
     */
    public function payload(): HostOpenPlanPayload
    {
        return HostOpenPlanPayload::from([
            'type' => $this->type,
            'restart' => $this->restart->value,
            'argv' => $this->argv,
            'restart_argv' => $this->restartArgv,
            'restart_when_file' => $this->restartWhenFile,
            'environment' => $this->environment,
            'folder' => $this->folder,
            'container' => $this->container?->protocolData(),
            'size' => ['columns' => $this->columns, 'rows' => $this->rows],
            'files' => array_map(fn (PlanFile $file) => $file->protocolData(), $this->files),
            'folders' => $this->folders,
            'inherit' => $this->inherit,
            'side_sockets' => $this->sideSockets,
            'read_files' => $this->readFiles,
            'redact_rules' => array_map(fn (RedactRule $rule) => $rule->protocolData(), $this->redactRules),
            'gate' => $this->gate,
            'kept_files' => $this->keptFiles,
            'state_files' => array_map(fn (PlanStateFile $file) => $file->protocolData(), $this->stateFiles),
            'raw_bytes' => $this->isRawBytes,
            'make_folder' => $this->shouldMakeFolder,
            'exit_log_lines' => self::EXIT_LOG_LINES_LIMIT,
            'exit_log_bytes' => self::EXIT_LOG_BYTES_LIMIT,
            'drain_ms' => self::DRAIN_MS,
            'spool_bytes' => self::SPOOL_BYTES_LIMIT,
        ]);
    }
}
