<?php

declare(strict_types=1);

namespace App\Engine\Machine;

use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Machine\Dto\ProcessorTime;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads the machine the journal's containers run on: the server itself, or on a Mac the machine Docker made there. A
 * container sees the memory and the processors of that machine in its own /proc.
 */
final readonly class MachineReader
{
    /**
     * The bytes in the unit the memory file counts in.
     */
    private const int KILOBYTE = 1024;

    public function __construct(
        private Filesystem $files,
        #[Config('journal.machine_folder')]
        private string $folder,
    ) {}

    /**
     * The memory of the machine now; none where the system does not say it.
     *
     * @return Option<MachineMemory>
     */
    public function memory(): Option
    {
        $lines = $this->linesOf('meminfo');
        $total = self::bytesNamed('MemTotal', $lines);
        $available = self::bytesNamed('MemAvailable', $lines);

        if ($total === 0) {
            return new None();
        }

        return new Some(new MachineMemory($total, $available));
    }

    /**
     * How many processors the machine has; none where the system does not say it.
     *
     * @return Option<int>
     */
    public function cores(): Option
    {
        $processors = preg_grep('/^processor\s*:/', $this->linesOf('cpuinfo')) ?: [];

        return Option::when($processors !== [], count($processors));
    }

    /**
     * What the processors did since the machine started; none where the system does not say it.
     *
     * @return Option<ProcessorTime>
     */
    public function processorTimes(): Option
    {
        return Option::fromArraysValue($this->linesOf('stat'), 0)->flatMap(ProcessorTime::ofLine(...));
    }

    /**
     * The lines of the file the system keeps about itself; none on a system without it.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function linesOf(string $name): array
    {
        $path = "{$this->folder}/{$name}";

        if (! $this->files->isReadable($path)) {
            return [];
        }

        return explode("\n", $this->files->get($path));
    }

    /**
     * The amount on the line with the name, in bytes; zero without that line.
     *
     * @param  string  $name
     * @param  list<string>  $lines
     * @return int
     */
    private static function bytesNamed(string $name, array $lines): int
    {
        foreach ($lines as $line) {
            if (preg_match("/^{$name}:\s+(\d+) kB$/", $line, $found) === 1) {
                return (int) $found[1] * self::KILOBYTE;
            }
        }

        return 0;
    }
}
