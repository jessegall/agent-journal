<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\Contracts\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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

        $machine = new Some(self::MACHINES[$platform]);

        if (! self::machineOf($header)->isSameAs($machine)) {
            throw ArchiveRefused::architecture($member, $platform);
        }
    }

    /**
     * The processor a program is made for, as its header names it; none for a file that is no Linux program.
     *
     * @param  string  $header
     * @return Option<int>
     */
    private static function machineOf(string $header): Option
    {
        if (! str_starts_with($header, self::LINUX_PROGRAM_START) || strlen($header) !== self::HEADER_BYTES) {
            return new None();
        }

        $fields = unpack('v', $header, self::MACHINE_OFFSET) ?: [];

        return Option::fromValue($fields[1] ?? null);
    }
}
