<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Enums\MountType;

/**
 * What a container sees at one path, read-only or writable: a folder of the daemon's machine (an absolute source), a
 * named volume (any other source), or an empty folder that hides what lies beneath it. A bind never includes the mounts
 * under its source, so a container sees exactly the folder it was given.
 */
final class Mount extends JournalDto
{
    /**
     * The temporary folder of every agent image.
     */
    private const string TEMPORARY = '/tmp';

    /**
     * Where a provider container sees its own stdio folder.
     */
    public const string DRIVER_STDIO_FOLDER = '/run/journal-driver';

    /**
     * Where an agent container sees the journal's published instructions, which each image links its program to.
     */
    public const string INSTRUCTIONS_FOLDER = '/journal/instructions';

    public readonly MountType $type;

    public function __construct(
        public readonly string $source,
        public readonly string $target,
        public readonly bool $isReadOnly,
        MountType|null $type = null,
    ) {
        $sourceType = str_starts_with($source, '/') ? MountType::Bind : MountType::Volume;

        $this->type = $type ?? $sourceType;
    }

    /**
     * The source seen writable at the path.
     */
    public static function writable(string $source, string $target): self
    {
        return self::from(['source' => $source, 'target' => $target, 'isReadOnly' => false]);
    }

    /**
     * The source seen read only at the path.
     */
    public static function readOnly(string $source, string $target): self
    {
        return self::from(['source' => $source, 'target' => $target, 'isReadOnly' => true]);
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
     * @return bool
     */
    public function isReportedAs(array $reported): bool
    {
        $isSameMount = ($reported['Type'] ?? null) === $this->type->value
            && ($reported['Destination'] ?? null) === $this->target
            && ($reported['RW'] ?? null) === ! $this->isReadOnly;

        return $isSameMount && $this->type->sourceIn($reported) === $this->source;
    }

    /**
     * The folder of one generation of a session's driver, where the provider's stdio is served on a socket. It is a
     * folder of its own under the root every generation shares, so no agent sees another session's socket.
     */
    public static function driverStdioOf(string $root, string $sessionId, string $generation): self
    {
        return new self("{$root}/{$sessionId}/{$generation}", self::DRIVER_STDIO_FOLDER, false);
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
