<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;

/**
 * A command name an image offers: the tool it belongs to, the file it must lead to, what a check runs it with, whether
 * the image is of no use without it, and whether an install step brings the file or the agent image already holds it.
 */
final class AvailableProgram extends JournalDto
{
    /**
     * The name the checks of a driver's own program stand under, in place of a tool.
     */
    private const string DRIVER = 'driver';

    /**
     * @param  string  $tool
     * @param  string  $name
     * @param  string  $path
     * @param  list<string>  $arguments
     * @param  bool  $isEssential
     * @param  bool  $isInstalled
     */
    public function __construct(
        public readonly string $tool,
        public readonly string $name,
        public readonly string $path,
        public readonly array $arguments,
        public readonly bool $isEssential,
        public readonly bool $isInstalled,
    ) {}

    /**
     * The own program of a driver, without which no agent starts.
     */
    public static function ofDriver(string $name): self
    {
        return new self(
            self::DRIVER,
            $name,
            "/usr/local/bin/{$name}",
            [
                '--version',
            ],
            true,
            false,
        );
    }

    /**
     * A program of a tool, at its path in the image.
     *
     * @param  string  $tool
     * @param  string  $name
     * @param  string  $path
     * @param  list<string>  $arguments
     * @param  bool  $isInstalled
     * @return self
     */
    public static function ofTool(string $tool, string $name, string $path, array $arguments, bool $isInstalled): self
    {
        return new self(
            $tool,
            $name,
            $path,
            $arguments,
            false,
            $isInstalled,
        );
    }
}
