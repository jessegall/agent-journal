<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Enums\MountType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What a container sees at one path, read-only or writable: a folder of the daemon's machine (an absolute source), a
 * named volume (any other source), one folder inside a volume or inside a folder of the machine, or an empty folder that
 * hides what lies beneath it. A bind never includes the mounts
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
     * Where an agent container sees the journal's published instructions, which each image links its driver to.
     */
    public const string INSTRUCTIONS_FOLDER = '/journal/instructions';

    /**
     * Where a disposable agent's container sees its prompt.
     */
    public const string PROMPT_FOLDER = '/prompt';

    /**
     * How the name of a volume that stands for a folder of the daemon's machine starts.
     */
    private const string FOLDER_VOLUME_PREFIX = 'journal-folder-';

    public readonly MountType $type;

    /**
     * @param  string  $target
     * @param  bool  $isReadOnly
     * @param  Option<MountType>  $type
     * @param  Option<string>  $subpath  the folder inside a volume the container sees; none for the whole volume
     * @param  Option<string>  $source  the folder or volume the container sees; none for a tmpfs, which has no source
     * @param  Option<string>  $folder  the folder of the machine the volume stands for; none for a volume of its own
     */
    public function __construct(
        public readonly string $target,
        public readonly bool $isReadOnly,
        Option $type = new None(),
        public readonly Option $subpath = new None(),
        public readonly Option $source = new None(),
        public readonly Option $folder = new None(),
    ) {
        $this->type = $type->getOrCall(fn () => $this->typeOfSource());
    }

    /**
     * The source seen at the path, read only or writable.
     */
    public static function at(string $source, string $target, bool $isReadOnly): self
    {
        return self::from([
            'source' => $source,
            'target' => $target,
            'isReadOnly' => $isReadOnly,
        ]);
    }

    /**
     * The source seen writable at the path.
     */
    public static function writable(string $source, string $target): self
    {
        return self::at($source, $target, false);
    }

    /**
     * The source seen read only at the path.
     */
    public static function readOnly(string $source, string $target): self
    {
        return self::at($source, $target, true);
    }

    /**
     * The same source seen at another path, read-only or writable.
     */
    public function seenAt(string $target, bool $isReadOnly): self
    {
        return clone ($this, [
            'target' => $target,
            'isReadOnly' => $isReadOnly,
        ]);
    }

    /**
     * One folder inside a volume, seen at the path in place of the whole volume.
     */
    public static function volumeFolder(string $volume, string $subpath, string $target, bool $isReadOnly): self
    {
        return new self($target, $isReadOnly, new Some(MountType::Volume), new Some($subpath), new Some($volume));
    }

    /**
     * One folder inside a folder of the daemon's machine that others may write in. It goes through a volume that stands for
     * the outer folder, as Docker then refuses an inner one that is a link out of it, which a plain path would follow.
     */
    public static function innerFolder(string $folder, string $subpath, string $target, bool $isReadOnly): self
    {
        $volume = self::FOLDER_VOLUME_PREFIX.hash('xxh128', $folder);

        return clone (self::volumeFolder($volume, $subpath, $target, $isReadOnly), ['folder' => new Some($folder)]);
    }

    /**
     * An empty read-only folder at the path, which hides whatever the container would otherwise see there.
     */
    public static function mask(string $target): self
    {
        return new self($target, true, new Some(MountType::Tmpfs));
    }

    /**
     * Whether a mount Docker reports for a container is this one: the same type, source, target, access and folder
     * inside a volume.
     *
     * @param  array<string, mixed>  $reported
     * @return bool
     */
    public function isReportedAs(array $reported): bool
    {
        if (! $this->isSameMount($reported)) {
            return false;
        }

        $isSameSubpath = $this->subpath->isSameAs(Option::fromArraysValue($reported, 'Subpath'));
        $isSameSource = $this->source->isSameAs($this->type->sourceIn($reported));

        return $isSameSubpath && $isSameSource;
    }

    /**
     * The type a source names: a folder of the daemon's machine for an absolute path, a named volume for any other.
     */
    private function typeOfSource(): MountType
    {
        $isFolder = $this->source->filter(self::isFolderPath(...))->isDefined();

        if ($isFolder) {
            return MountType::Bind;
        }

        return MountType::Volume;
    }

    /**
     * Whether the source is a path on the daemon's machine.
     */
    private static function isFolderPath(string $source): bool
    {
        return str_starts_with($source, '/');
    }

    /**
     * Whether it is same mount.
     *
     * @param  array<string, mixed>  $reported
     * @return bool
     */
    private function isSameMount(array $reported): bool
    {
        return ($reported['Type'] ?? null) === $this->type->value
            && ($reported['Destination'] ?? null) === $this->target
            && ($reported['RW'] ?? null) === ! $this->isReadOnly;
    }

    /**
     * The folder of one generation of a session's driver, where the provider's stdio is served on a socket. It is a
     * folder of its own under the root every generation shares, so no agent sees another session's socket.
     */
    public static function driverStdioOf(string $root, string $sessionId, string $generation): self
    {
        $folder = "{$root}/{$sessionId}/{$generation}";

        return self::writable($folder, self::DRIVER_STDIO_FOLDER);
    }

    /**
     * The session's temporary folder, one volume shared by its turns and its work container, so a file a turn writes
     * there is found by the process it starts.
     */
    public static function temporaryOf(string $sessionId): self
    {
        $volume = "journal-tmp-{$sessionId}";

        return self::writable($volume, self::TEMPORARY);
    }
}
