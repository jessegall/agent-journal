<?php

declare(strict_types=1);

namespace App\Agents\Values;

/**
 * Fields a start merges into a driver's own state file before the driver runs, such as Claude Code's first-run
 * answers: the file as the process sees it, by its folder placeholder, and the fields as a JSON object, in which the
 * host replaces the work folder's token with the folder the process starts in. The file's other fields stay.
 */
final readonly class PlanStateFile
{
    /**
     * The token the host replaces with the folder the process starts in.
     */
    public const string WORK_FOLDER = '{workdir}';

    /**
     * @param  string  $fields  the fields to merge into the file, as the JSON object the host reads
     */
    private function __construct(
        public string $file,
        public string $fields,
    ) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public static function of(string $file, array $fields): self
    {
        return new self($file, json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT));
    }

    /**
     * @return array{file: string, fields: string}
     */
    public function protocolData(): array
    {
        return [
            'file' => $this->file,
            'fields' => $this->fields,
        ];
    }
}
