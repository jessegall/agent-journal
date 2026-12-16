<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryLink;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * A tool: the install step that puts it in an image, the programs it offers by name, the arguments its check runs it
 * with, each a separate string no shell reads, and the group it is shown in.
 */
final class ToolDefinitionData extends JournalData implements EntryDefinition
{
    /**
     * @param  EntryReferenceData  $step
     * @param  list<string>  $programs  the command names it offers
     * @param  list<string>  $arguments  what its check runs the first program with, such as --version
     * @param  string  $group
     */
    public function __construct(
        public readonly EntryReferenceData $step,
        #[Min(1), Max(16)]
        public readonly array $programs,
        #[Present, Max(16)]
        public readonly array $arguments,
        public readonly string $group,
    ) {}

    #[Override]
    public function links(): array
    {
        return [
            EntryLink::step($this->step),
        ];
    }
}
