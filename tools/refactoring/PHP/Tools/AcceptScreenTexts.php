<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ScreenTextValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes every screen text the project shows to the reviewed list, after they were read and the odd ones rewritten.
 * ScreenTextValidator finds the texts; the list keeps each once, sorted.
 */
final class AcceptScreenTexts extends RefactorTool
{
    private const string LIST = 'tools/refactoring/naming/reviewed-texts.txt';

    /**
     * @param  list<string>  $folders  absolute folders to read, the validator's own when none are given
     */
    public function __construct(private readonly string $listPath = '', private readonly array $folders = []) {}

    protected function steps(): array
    {
        return [$this->recordTexts(...)];
    }

    private function recordTexts(CodebaseTree $tree): void
    {
        $validator = new ScreenTextValidator();
        $folders = $this->folders === [] ? $validator->paths() : $this->folders;
        $path = $this->listPath === '' ? dirname(__DIR__, 4).'/'.self::LIST : $this->listPath;
        $lines = ScreenTextValidator::reviewLines(ArchitectureTester::findingsInFolders($validator, $folders));

        $tree->textFile($path)->rewriteText(implode("\n", $lines)."\n");
    }
}
