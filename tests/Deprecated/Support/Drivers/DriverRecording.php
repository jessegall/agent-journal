<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Drivers;

use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Dtos\DriverFrame;
use App\Deprecated\Drivers\Enums\DriverFrameType;

/**
 * A real recording of a kept provider's stdio, sanitized: each line says its generation, its direction (argv, pid, in,
 * out, exit) and what was written.
 */
final readonly class DriverRecording
{
    private function __construct(private string $file) {}

    public static function of(string $name): self
    {
        return new self(__DIR__."/../../Fixtures/Drivers/{$name}");
    }

    /**
     * The recorded lines of one generation in one direction, in order.
     *
     * @return list<string>
     */
    public function linesOf(string $generation, string $direction): array
    {
        $lines = [];

        foreach (file($this->file, FILE_IGNORE_NEW_LINES) as $recorded) {
            $entry = json_decode($recorded, true);
            $isWanted = $entry['generation'] === $generation && $entry['direction'] === $direction;
            $lines = $isWanted ? [...$lines, $entry['line']] : $lines;
        }

        return $lines;
    }

    /**
     * The frames the protocol reads from every line the recorded generation wrote, as type and text.
     *
     * @return list<array{DriverFrameType, string}>
     */
    public function framesOf(ContainerDriver $protocol, string $generation, DriverContext $context): array
    {
        $frames = [];

        foreach ($this->linesOf($generation, 'out') as $line) {
            $frames = [...$frames, ...$protocol->receive($line, $context)];
        }

        return array_map(self::pairOf(...), $frames);
    }

    /**
     * @return array{DriverFrameType, string}
     */
    private static function pairOf(DriverFrame $frame): array
    {
        return [$frame->type, $frame->text];
    }
}
