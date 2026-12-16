<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\JournalFilesystem;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * Checks that a program is made for the processor it has to run on, by the header of its file. A script has none and runs
 * on any.
 */
final readonly class ProgramArchitecture
{
    public function __construct(private JournalFilesystem $files) {}

    /**
     * The linux program start.
     */
    private const string LINUX_PROGRAM_START = "\x7fELF";

    /**
     * The header bytes.
     */
    private const int HEADER_BYTES = 20;

    /**
     * The machine offset.
     */
    private const int MACHINE_OFFSET = 18;

    /**
     * The number a Linux program carries for each platform.
     */
    private const array MACHINES = [
        'linux/amd64' => 0x3E,
        'linux/arm64' => 0xB7,
    ];

    /**
     * The platform this journal itself runs on, which is the one its images are built for.
     */
    public static function hostPlatform(): string
    {
        return match (php_uname('m')) {
            'arm64', 'aarch64' => 'linux/arm64',
            default => 'linux/amd64',
        };
    }

    /**
     * Refuses a program of another processor, or of another system than Linux.
     *
     * @param  string  $platform
     * @param  string  $path
     * @param  string  $member
     *
     * @throws ArchiveRefused
     */
    public function assertRunsOn(string $platform, string $path, string $member): void
    {
        $header = $this->files->startOf($path, self::HEADER_BYTES);

        if (str_starts_with($header, '#!')) {
            return;
        }

        $isLinuxProgram = str_starts_with($header, self::LINUX_PROGRAM_START) && strlen($header) === self::HEADER_BYTES;

        if (! $isLinuxProgram) {
            throw ArchiveRefused::architecture($member, $platform);
        }

        $fields = unpack('v', $header, self::MACHINE_OFFSET) ?: throw ArchiveRefused::architecture($member, $platform);
        $machine = $fields[1];

        if ($machine !== self::MACHINES[$platform]) {
            throw ArchiveRefused::architecture($member, $platform);
        }
    }
}
