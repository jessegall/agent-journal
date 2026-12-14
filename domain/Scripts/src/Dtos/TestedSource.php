<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptValidator;
use Spatie\LaravelData\Optional;

/**
 * The text a test runs: the one on the writer's screen when it was sent, else the saved script.
 */
final readonly class TestedSource
{
    public function __construct(private string|Optional $typed, private string $saved) {}

    /**
     * The text the test runs.
     */
    public function text(): string
    {
        return $this->typed instanceof Optional ? $this->saved : $this->typed;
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
