<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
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
     * @return static
     */
    public static function new(
        string $name,
        string $command,
        ProcessType $type = ProcessType::Command,
        bool $isShort = false,
        bool $isExternal = false,
        int|Option|null $memoryMegabytes = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
