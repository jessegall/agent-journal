<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Dtos\AgentRun;
use App\Engine\Docker\Enums\MountType;
use App\Deprecated\Sessions\Data\ExecutionPolicy;
use Spatie\LaravelData\Dto;

/**
 * What a container sees at one path, read-only or writable: a folder of the daemon's machine (an absolute source), a
 * named volume (any other source), or an empty folder that masks what lies beneath it. A bind never takes along the
 * mounts under its source, so a container sees exactly the folder it was given.
 */
final class Mount extends Dto
{
    /**
     * The home folder of the agent's user in every agent image.
     */
    private const string HOME = '/home/agent';

    /**
     * The temporary folder of every agent image.
     */
    private const string TEMPORARY = '/tmp';

    /**
     * Where a provider container sees its own stdio folder.
     */
    public const string DRIVER_STDIO_FOLDER = '/run/journal-driver';

    public readonly MountType $type;

    public function __construct(
        public readonly string $source,
        public readonly string $target,
        public readonly bool $isReadOnly,
        MountType|null $type = null,
    ) {
        $this->type = $type ?? (str_starts_with($source, '/') ? MountType::Bind : MountType::Volume);
    }

    /**
     * An empty read-only folder at the path, which hides whatever the container would otherwise see there.
     */
    public static function mask(string $target): self
    {
        return new self('', $target, true, MountType::Tmpfs);
    }

    /**
     * Whether a mount Docker reports for a container is this one: the same type, source, target and access.
     *
     * @param  array<string, mixed>  $reported
     */
    public function isReportedAs(array $reported): bool
    {
        $isSameMount = ($reported['Type'] ?? null) === $this->type->value
            && ($reported['Destination'] ?? null) === $this->target
            && ($reported['RW'] ?? null) === ! $this->isReadOnly;

        return $isSameMount && $this->type->sourceIn($reported) === $this->source;
    }

    /**
     * The folder of one generation of a session's kept driver, where the provider's stdio is served on a socket: a
     * folder of its own under the root every generation shares, so no agent sees another session's socket.
     */
    public static function driverStdioOf(string $root, string $sessionId, string $generation): self
    {
        return new self("{$root}/{$sessionId}/{$generation}", self::DRIVER_STDIO_FOLDER, false);
    }

    /**
     * The scratch folder a session in no project works in, a volume of its own session that outlives each run.
     */
    public static function scratchOf(string $sessionId): self
    {
        return new self("journal-scratch-{$sessionId}", ExecutionPolicy::SCRATCH_FOLDER, false);
    }

    /**
     * The account's login file, named as the driver names it, mounted read-only where the driver reads it.
     */
    public static function credentialsOf(ContainerDriver $driver, AgentRun $run, string $accounts): self
    {
        $file = basename($driver->credentialsFile());

        return new self("{$accounts}/{$run->account}/{$file}", $driver->credentialsFile(), true);
    }

    /**
     * The account's whole folder, read-only, for a login the driver reads beside its credentials, such as an API key.
     */
    public static function accountOf(AgentRun $run, string $accounts): self
    {
        return new self("{$accounts}/{$run->account}", ContainerDriver::ACCOUNT_FOLDER, true);
    }

    /**
     * The skills the session was handed, mounted read-only where the driver reads skills.
     */
    public static function skillsOf(ContainerDriver $driver, AgentRun $run, string $sessionSkills): self
    {
        return new self("{$sessionSkills}/{$run->session}", $driver->skillsFolder(), true);
    }

    /**
     * The agent's home folder under its driver, a volume that outlives each run, so the next run continues its
     * native session; a volume per driver is filled from that driver's own image, so a switched driver owns its home.
     */
    public static function homeOf(ContainerDriver $driver, string $agentId): self
    {
        return new self("journal-agent-home-{$agentId}-{$driver->key()}", self::HOME, false);
    }

    /**
     * The session's temporary folder, one volume shared by its turns and its work container, so a file a turn writes
     * there is found by the process it starts.
     */
    public static function temporaryOf(string $sessionId): self
    {
        return new self("journal-tmp-{$sessionId}", self::TEMPORARY, false);
    }
}
