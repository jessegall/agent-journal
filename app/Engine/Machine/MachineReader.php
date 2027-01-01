<?php

declare(strict_types=1);

namespace App\Engine\Machine;

use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Machine\Dto\ProcessorTime;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads the machine the journal's containers run on: the server itself, or on a Mac the machine Docker made there. A
 * container sees the memory and the processors of that machine in its own /proc.
 */
#[Scoped]
final readonly class MachineReader
{
    /**
     * The bytes in the unit the memory file counts in.
     */
    private const int KILOBYTE = 1024;

    /**
     * The start of a process on the line the system keeps of it, in ticks since the machine started.
     */
    private const string PROCESS_START = '/\)(?: \S+){19} (\d+)/';

    /**
     * The ticks the system counts in a second.
     */
    private const int TICKS_PER_SECOND = 100;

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

        return new Some(new MachineMemory($total, $available, self::bytesNamed('SwapFree', $lines)));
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
     * When the container of the journal started; none where the system does not say it.
     *
     * @return Option<CarbonImmutable>
     */
    public function startedAt(): Option
    {
        $uptime = Option::fromArraysValue($this->linesOf('uptime'), 0)->map(floatval(...));
        $startSecond = Option::fromArraysValue($this->linesOf('1/stat'), 0)->flatMap(self::startSecondOf(...));

        foreach ($uptime as $machineSeconds) {
            foreach ($startSecond as $second) {
                return new Some(CarbonImmutable::now()->subSeconds((int) ($machineSeconds - $second)));
            }
        }

        return new None();
    }

    /**
     * How many seconds the machine ran when the process of the line started; none for another line. Its name comes first
     * and may hold a space, so the fields count from the bracket after it.
     *
     * @param  string  $line
     * @return Option<float>
     */
    private static function startSecondOf(string $line): Option
    {
        if (preg_match(self::PROCESS_START, $line, $found) !== 1) {
            return new None();
        }

        return new Some((int) $found[1] / self::TICKS_PER_SECOND);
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
