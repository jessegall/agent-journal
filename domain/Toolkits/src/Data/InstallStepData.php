<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * An install step that puts files into an image: the steps it needs first, the platforms it runs on, the one source it
 * comes from, the digest of its reviewed recipe and the locked inputs it takes.
 */
final class InstallStepData extends JournalData implements EntryDefinition
{
    private const string PROGRAMS_FOLDER = '/opt/programs';

    /**
     * @param  list<EntryReferenceData>  $requires
     * @param  list<string>  $platforms  such as linux/amd64
     * @param  StepSource  $source
     * @param  string  $recipeDigest
     * @param  array<string, mixed>  $inputs
     */
    public function __construct(
        #[Present, DataCollectionOf(EntryReferenceData::class)]
        public readonly array $requires,
        public readonly array $platforms,
        public readonly StepSource $source,
        public readonly string $recipeDigest,
        #[Present]
        public readonly array $inputs,
    ) {}

    #[Override]
    public function links(): array
    {
        return array_map(EntryLink::step(...), $this->requires);
    }

    #[Override]
    public function entryType(): EntryType
    {
        return EntryType::Step;
    }

    /**
     * The step with every file it puts under the folder of one key moved to the folder of another; refused for a step
     * that was not checked from an archive, whose files cannot move.
     *
     * @throws ToolkitRefused
     */
    public function relocated(string $fromKey, string $toKey): self
    {
        if ($this->source->isNot(StepSource::Archive)) {
            throw ToolkitRefused::notRelocatable();
        }

        $inputs = $this->inputs;
        $fromFolder = self::PROGRAMS_FOLDER."/{$fromKey}/";
        $toFolder = self::PROGRAMS_FOLDER."/{$toKey}/";

        array_walk_recursive($inputs, static function (mixed &$value) use ($fromFolder, $toFolder): void {
            if (is_string($value) && str_starts_with($value, $fromFolder)) {
                $value = $toFolder.substr($value, strlen($fromFolder));
            }
        });

        return self::from([
            ...$this->toArray(),
            'inputs' => $inputs,
        ]);
    }

    /**
     * {@inheritDoc}
     *
     * An install step's copy moves its files to the folder of its new key.
     */
    #[Override]
    public function copied(string $fromKey, CopyToolkitEntryData $copy): self
    {
        return $this->relocated($fromKey, $copy->key);
    }

    #[Override]
    public function offeredPrograms(): array
    {
        return [];
    }
}
