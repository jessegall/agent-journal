<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Data\ProjectFileData;
use Domain\Projects\Data\ProjectFolderData;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectQuestionType;
use Domain\Projects\Enums\ProjectReadRefusal;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What came back for one folder or file the editor asked for: what it holds, or why that is not given.
 */
#[TypeScript]
final class CodeAnswerData extends JournalData
{
    /**
     * @param  ProjectQuestionType  $type
     * @param  string  $path
     * @param  Option<ProjectFolderData>  $folder
     * @param  Option<ProjectFileData>  $file
     * @param  Option<ProjectReadRefusal>  $refusal
     */
    public function __construct(
        public readonly ProjectQuestionType $type,
        public readonly string $path,
        public readonly Option $folder = new None(),
        public readonly Option $file = new None(),
        public readonly Option $refusal = new None(),
    ) {}

    /**
     * The answer beside what was asked.
     */
    public static function answering(ProjectQuestion $question, ProjectAnswer $answer): self
    {
        return new self($question->type, $question->path, $answer->folder, $answer->file, $answer->refusal);
    }
}
