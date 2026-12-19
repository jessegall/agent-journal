<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryCopy;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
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
     * @param  array<string, string>  $programs  each command name it offers, with the program of its step that name runs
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function links(): array
    {
        return [EntryLink::step($this->step)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entryType(): EntryType
    {
        return EntryType::Tool;
    }

    /**
     * The tool offering each of its programs under the name given for it; refused unless every program, and only those,
     * has a new name.
     *
     * @param  array<string, string>  $exports
     * @return self
     *
     * @throws ToolkitRefused
     */
    public function renamedPrograms(array $exports): self
    {
        $this->assertNamesEach($exports);

        $renamed = [];

        foreach ($this->programs as $name => $source) {
            $renamed[$exports[$name]] = $source;
        }

        return self::from([
            ...$this->toArray(),
            'programs' => $renamed,
        ]);
    }

    /**
     * Refuses names that leave a program out, name one the tool does not offer, or stand twice.
     *
     * @param  array<string, string>  $exports
     *
     * @throws ToolkitRefused
     */
    private function assertNamesEach(array $exports): void
    {
        $given = array_keys($exports);
        $offered = $this->availablePrograms();

        sort($given);
        sort($offered);

        $hasOneNameEach = count(array_unique($exports)) === count($exports);

        if ($given !== $offered || ! $hasOneNameEach) {
            throw ToolkitRefused::exports();
        }
    }

    /**
     * {@inheritDoc}
     *
     * A tool's copy offers its programs under the names the copy gives them.
     */
    #[Override]
    public function copied(string $fromKey, EntryCopy $copy): self
    {
        return $this->renamedPrograms($copy->exports);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function availablePrograms(): array
    {
        return array_keys($this->programs);
    }
}
