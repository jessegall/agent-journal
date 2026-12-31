<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Enums\ProjectQuestionType;

/**
 * A question about the files of a project: what one folder or one file holds, by its path from the project.
 */
final class ProjectQuestion extends JournalDto
{
    private function __construct(
        public readonly ProjectQuestionType $type,
        public readonly string $path,
    ) {}

    /**
     * What the folder holds; the project itself with an empty path.
     */
    public static function folder(string $path): self
    {
        return new self(ProjectQuestionType::Folder, $path);
    }

    /**
     * What the file holds.
     */
    public static function file(string $path): self
    {
        return new self(ProjectQuestionType::File, $path);
    }

    /**
     * The question as the program that reads the files takes it.
     *
     * @return array{ask: string, path: string}
     */
    public function body(): array
    {
        return [
            'ask' => $this->type->value,
            'path' => $this->path,
        ];
    }
}
