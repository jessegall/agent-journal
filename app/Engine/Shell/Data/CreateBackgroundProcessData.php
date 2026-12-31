<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Attributes\PlainCommand;
use App\Engine\Shell\Enums\ProcessType;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a background process is made with: its name, its command and what it is for.
 */
final class CreateBackgroundProcessData extends CommandData
{
    /**
     * The most megabytes an agent may expect.
     */
    private const int MEGABYTES_LIMIT = 1024 * 1024;

    /**
     * @param  string  $name
     * @param  string  $command
     * @param  ProcessType  $type
     * @param  bool  $isShort  whether it is done within a minute, so it need not wait for the long ones
     * @param  bool  $isExternal  whether its work runs on another machine, so it waits for nothing on this one
     * @param  Option<int>  $memoryMegabytes  the memory its agent expects it to take
     * @param  bool  $isEndQuoted  whether the notice of its end quotes its last lines
     * @param  Option<string>  $machine  the machine it has to run on, by its id or name; none beside its agent
     */
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(4000), PlainCommand]
        public readonly string $command,
        public readonly ProcessType $type,
        public readonly bool $isShort = false,
        public readonly bool $isExternal = false,
        #[Between(1, self::MEGABYTES_LIMIT)]
        public readonly Option $memoryMegabytes = new None(),
        public readonly bool $isEndQuoted = false,
        #[ChildValue, Max(120)]
        public readonly Option $machine = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  string  $command
     * @param  ProcessType  $type
     * @param  bool  $isShort
     * @param  bool  $isExternal
     * @param  int|Option<int>|null  $memoryMegabytes
     * @param  bool  $isEndQuoted
     * @param  string|Option<string>|null  $machine
     * @return static
     */
    public static function new(
        string $name,
        string $command,
        ProcessType $type = ProcessType::Command,
        bool $isShort = false,
        bool $isExternal = false,
        int|Option|null $memoryMegabytes = null,
        bool $isEndQuoted = false,
        string|Option|null $machine = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * A command a user wrote for the journal to run, taken as written with its pipes and redirects, whose end is told with
     * its last lines.
     */
    public static function ofUser(string $name, string $command): static
    {
        return new static($name, $command, ProcessType::Build, isEndQuoted: true);
    }
}
