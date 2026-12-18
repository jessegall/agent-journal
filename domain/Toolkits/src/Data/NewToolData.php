<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new tool is made of: the install step that puts it on an image, by its key, each command agents type with the
 * program of that step it runs, and the arguments its check runs the first command with.
 */
final class NewToolData extends JournalData
{
    /**
     * @param  string  $step
     * @param  array<string, string>  $commands  each command name with the program of the step it runs
     * @param  list<string>  $arguments  such as --version
     */
    public function __construct(
        #[Filled, Max(120)]
        public readonly string $step,
        #[Min(1), Max(16)]
        public readonly array $commands,
        #[Present, Max(16)]
        public readonly array $arguments,
    ) {}
}
