<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Shell\Attributes\PlainCommand;
use App\Engine\Shell\Enums\ProcessType;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a background process is made with: its name, its command and what it is for.
 */
final class CreateBackgroundProcessData extends CommandData
{
    /**
     * @param  string  $name
     * @param  string  $command
     * @param  ProcessType  $type
     * @param  bool  $isShort  whether it is done within a minute, so it need not wait for the long ones
     * @param  bool  $isExternal  whether its work runs on another machine, so it waits for nothing on this one
     */
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(4000), PlainCommand]
        public readonly string $command,
        public readonly ProcessType $type,
        public readonly bool $isShort = false,
        public readonly bool $isExternal = false,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $name,
        string $command,
        ProcessType $type = ProcessType::Command,
        bool $isShort = false,
        bool $isExternal = false,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
