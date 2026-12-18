<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Parsing\Enums\RedirectType;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\RedirectToken;

/**
 * A redirect of a command: its operator, the descriptor it names, its target and the here document it opens.
 */
final class Redirect extends JournalDto
{
    /**
     * @param  RedirectType  $type
     * @param  Option<int>  $descriptor
     * @param  Argument  $target
     * @param  SourceSpan  $span
     * @param  Option<HereDocument>  $hereDocument
     */
    public function __construct(
        public readonly RedirectType $type,
        public readonly Option $descriptor,
        public readonly Argument $target,
        public readonly SourceSpan $span,
        public readonly Option $hereDocument,
    ) {}

    /**
     * The redirect a redirect operator and the argument after it make.
     */
    public static function of(RedirectToken $operator, ArgumentToken $target): self
    {
        $operatorSpan = $operator->span();
        $span = $operatorSpan->through($target->span());

        return new self($operator->type, $operator->descriptor, $target->argument, $span, $operator->hereDocument);
    }

    /**
     * The arguments of this redirect that may run commands: its target and the body of its here document.
     *
     * @return list<Argument>
     */
    public function commandArguments(): array
    {
        return [
            $this->target,
            ...$this->hereDocument->flatMap(self::bodyArgumentOf(...)),
        ];
    }

    /**
     * The body of a here document read as an argument.
     *
     * @param  HereDocument  $hereDocument
     * @return Option<Argument>
     */
    private static function bodyArgumentOf(HereDocument $hereDocument): Option
    {
        return $hereDocument->bodyArgument;
    }
}
