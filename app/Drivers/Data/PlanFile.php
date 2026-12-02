<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use Spatie\LaravelData\Dto;

/**
 * One file a process plan hands its process, such as a driver's settings: a plain name in the process's own files
 * folder, and its whole content.
 */
final class PlanFile extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly string $content,
        // A file the journal generated, whose {folder:...} and {host:...} placeholders the host fills before writing it.
        public readonly bool $isTemplate = false,
        // A file only the driver may read, never the commands its model runs, such as a seal's key.
        public readonly bool $isDriverOnly = false,
    ) {}

    /**
     * A file only the driver may read, such as the key that seals its offline hook replies.
     */
    public static function driverOnly(string $name, string $content): self
    {
        return new self($name, $content, isDriverOnly: true);
    }

    /**
     * A file the journal generated for the start, such as a settings file, which names the start's folders and the
     * host's executables by their placeholders.
     */
    public static function template(string $name, string $content): self
    {
        return new self($name, $content, true);
    }
}
