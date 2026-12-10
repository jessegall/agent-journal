<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Agents use the journal through its tools, and the command line is for the user at a terminal: no text in app, a
 * domain or the language files names a journal command line, except the files that write for the user's terminal. Each
 * fault is "path:line" of the text.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AgentTextToolNameValidator extends ArchitectureValidator
{
    private const string COMMAND_LINE = '/\bjournal (?:skill|memory|question|plan|phase|task|message|reader|'
        .'command-type|command-request|output|doc|report|sequence|reminder|rule|check|worker|proof|agent|alias) [a-z]/';

    /**
     * The files that write for the user at a terminal, where a command line is the right text to show.
     */
    private const array FOR_THE_USER = [
        'app/Api/Connections/RunProjectCommandPayload.php',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'agent-text-tool-names:1';
    }

    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain', 'lang']);
    }

    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $isCode = self::regexMatch('#^(?:app|lang)/|^domain/[^/]+/src/#', $relative) === 1;

        if (! $isCode || in_array($relative, self::FOR_THE_USER, true)) {
            return [];
        }

        $texts = [
            ...NodeIndex::findInstanceOf($file->statements, String_::class),
            ...NodeIndex::findInstanceOf($file->statements, InterpolatedStringPart::class),
        ];
        $faults = [];

        foreach ($texts as $text) {
            if (self::regexMatch(self::COMMAND_LINE, $text->value) === 1) {
                $faults[] = "{$relative}:{$text->getStartLine()}";
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Name the tool in agent text, not a journal command line.';
    }
}
