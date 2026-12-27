<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\DomainFolder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Mcp\Data\ToolAnswersData;
use Illuminate\Filesystem\Filesystem;
use Laravel\Mcp\Server\Tool;

/**
 * Reads what a tool gives back out of the file its owner ships, which the tests of the tools record.
 */
final readonly class ToolAnswerReader
{
    /**
     * The file in the folder of a domain, and in that of the journal for its own tools.
     */
    private const string FILE = 'resources/tool-answers.json';

    public function __construct(private Filesystem $files) {}

    /**
     * What the tool gives back; none for one without a recorded answer, such as a tool of a plugin.
     *
     * @param  Tool  $tool
     * @return Option<ToolSchema>
     */
    public function answerOf(Tool $tool): Option
    {
        return $this->schemaOf($tool)->map(ToolSchema::ofAnswer(...));
    }

    /**
     * The JSON Schema of what the tool gives back; none for one without a recorded answer.
     *
     * @param  Tool  $tool
     * @return Option<array<string, mixed>>
     */
    public function schemaOf(Tool $tool): Option
    {
        $path = self::pathFor($tool);

        if (! $this->files->exists($path)) {
            return new None();
        }

        $recorded = ToolAnswersData::from($this->files->json($path));

        return Option::fromArraysValue($recorded->answers, $tool->name());
    }

    /**
     * Where the answers of the tools stand that have the same owner as this one.
     */
    public static function pathFor(Tool $tool): string
    {
        return DomainFolder::find($tool::class)
            ->map(static fn (string $folder): string => base_path("domain/{$folder}/".self::FILE))
            ->getOrElse(base_path(self::FILE));
    }
}
