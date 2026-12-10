<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Scripts\Data\Flows\FlowGraphData;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptDiagnostic;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptValidation;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile's shared draft as every editor reads it: its revision, its script text and command definitions, and what
 * checking it found, against the catalogue it was checked with.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileDraftData extends Data
{
    /**
     * @param  list<NamedCommand>  $commands
     * @param  list<ScriptDiagnostic>  $diagnostics
     */
    public function __construct(
        public readonly StartProfileKey $profile,
        public readonly int $revision,
        public readonly string $source,
        #[DataCollectionOf(NamedCommand::class)]
        public readonly array $commands,
        #[DataCollectionOf(ScriptDiagnostic::class)]
        public readonly array $diagnostics,
        public readonly string|null $graphDigest,
        public readonly string $catalogueDigest,
        public readonly FlowGraphData|null $flowchart,
        public readonly int $workingVersion = 0,
    ) {}

    /**
     * The draft at a revision with what one check of its source found; a source that compiles has a flowchart.
     */
    public static function fromValidation(
        StartProfileKey $profile,
        int $revision,
        ScriptSource $source,
        ScriptValidation $validation,
        int $workingVersion = 0,
    ): self {
        $flowchart = null;

        if ($validation->compiled !== null) {
            $flowchart = FlowGraphData::fromCompiled($validation->compiled);
        }

        return new self(
            $profile,
            $revision,
            $source->text,
            $source->commands,
            $validation->diagnostics,
            $validation->compiled?->definitionDigest,
            $validation->catalogueDigest,
            $flowchart,
            $workingVersion,
        );
    }
}
