<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;

/**
 * Parses one command with the parser of the type of command that starts at the cursor.
 */
final readonly class CommandParser
{
    public function __construct(
        private SubshellParser $subshells,
        private GroupParser $groups,
        private UnsupportedConstructParser $unsupportedConstructs,
        private SimpleCommandParser $simpleCommands,
    ) {}

    /**
     * Parses the command at the cursor, refusing the line when no command starts there.
     */
    public function parse(ParseCursor $cursor): Node
    {
        foreach ($this->typeParsers() as $typeParser) {
            if ($typeParser->starts($cursor)) {
                return $typeParser->parse($cursor);
            }
        }

        $cursor->refuse(__('core.engine.shell.parsing.grammar.parsers.command.parse.refuse'));
    }

    /**
     * The parsers of each type of command, in the order they are tried.
     *
     * @return list<CommandTypeParser>
     */
    private function typeParsers(): array
    {
        return [
            $this->subshells,
            $this->groups,
            $this->unsupportedConstructs,
            $this->simpleCommands,
        ];
    }
}
