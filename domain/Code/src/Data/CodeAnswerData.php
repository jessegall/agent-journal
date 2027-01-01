<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Data\ProjectFileData;
use Domain\Projects\Data\ProjectFolderData;
use Domain\Projects\Data\ProjectNamesData;
use Domain\Projects\Data\ProjectTextData;
use Domain\Projects\Data\ProjectUsagesData;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectQuestionType;
use Domain\Projects\Enums\ProjectReadRefusal;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What came back for one folder, file or search the editor asked for: what it holds, or why that is not given.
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
     * @param  Option<ProjectNamesData>  $names
     * @param  Option<ProjectTextData>  $text
     * @param  Option<ProjectUsagesData>  $usages
     */
    public function __construct(
        public readonly ProjectQuestionType $type,
        public readonly string $path,
        public readonly Option $folder = new None(),
        public readonly Option $file = new None(),
        public readonly Option $refusal = new None(),
        public readonly Option $names = new None(),
        public readonly Option $text = new None(),
        public readonly Option $usages = new None(),
    ) {}

    /**
     * The answer beside what was asked.
     */
    public static function answering(ProjectQuestion $question, ProjectAnswer $answer): self
    {
        return new self(
            $question->type,
            $question->path,
            $answer->folder,
            $answer->file,
            $answer->refusal,
            $answer->names,
            $answer->text,
            $answer->usages,
        );
    }
}
