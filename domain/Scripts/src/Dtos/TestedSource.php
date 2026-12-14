<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Engine\Data\JournalDto;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptValidator;
use Spatie\LaravelData\Optional;

/**
 * The text a test runs: the one on the writer's screen when it was sent, else the saved script.
 */
final class TestedSource extends JournalDto
{
    public function __construct(
        private readonly string|Optional $typed,
        private readonly string $saved,
        private readonly ScriptAccess $access,
    ) {}

    /**
     * What the test run needs to know about its writer.
     */
    public function access(): ScriptAccess
    {
        return $this->access;
    }

    /**
     * The text the test runs.
     */
    public function text(): string
    {
        if ($this->typed instanceof Optional) {
            return $this->saved;
        }

        return $this->typed;
    }

    /**
     * The text compiled; refused while it does not compile.
     */
    public function compiled(): CompiledScriptData
    {
        $problems = ScriptValidator::problemsOf(ScriptParser::parse($this->text()));

        if ($problems !== []) {
            throw ScriptRefused::syntax($problems);
        }

        return CompiledScriptData::ofSource($this->text());
    }
}
