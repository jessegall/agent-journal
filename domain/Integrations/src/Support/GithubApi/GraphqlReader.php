<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\GraphqlOperation;
use Domain\Integrations\Dto\GraphqlSelection;
use Domain\Integrations\Exceptions\GraphqlUnreadable;

/**
 * Reads a GraphQL request whole, with its variables and its fragments filled in. It takes one query or one change and
 * nothing it does not know, so what it gives is all GitHub does with the request.
 */
final class GraphqlReader
{
    /**
     * How deep a request may go, which also ends a fragment that holds itself.
     */
    private const int MAX_DEPTH = 40;

    /**
     * How many fields a request may read, with those of its fragments counted each time they are used.
     */
    private const int MAX_SELECTIONS = 5000;

    private const string NAME = '/^[A-Za-z_]\w*$/D';

    private const array CLOSING_MARKS = [
        '{' => '}',
        '(' => ')',
        '[' => ']',
    ];

    /**
     * The words that say whether a field is read at all; every field counts here as one that is.
     */
    private const array DIRECTIVES = ['include', 'skip'];

    /**
     * The position of the token that is read next.
     */
    private int $next = 0;

    private int $depth = 0;

    private int $selectionCount = 0;

    /**
     * The position of the type of each fragment.
     *
     * @var array<string, int>
     */
    private array $fragments = [];

    /**
     * The value of each variable the request names.
     *
     * @var array<string, mixed>
     */
    private array $values = [];

    /**
     * @param  list<string>  $tokens
     * @param  array<array-key, mixed>  $variables
     */
    private function __construct(private readonly array $tokens, private readonly array $variables) {}

    /**
     * The query or the change of the request; none when it cannot be read whole.
     *
     * @param  string  $text
     * @param  array<array-key, mixed>  $variables
     * @return Option<GraphqlOperation>
     */
    public static function read(string $text, array $variables): Option
    {
        try {
            return GraphqlTokenizer::tokensOf($text)
                ->map(static fn (array $tokens): GraphqlOperation => new self($tokens, $variables)->operation());
        } catch (GraphqlUnreadable) {
            return new None();
        }
    }

    /**
     * The one query or change of the request, once it is known where its fragments begin.
     */
    private function operation(): GraphqlOperation
    {
        $starts = [];

        while ($this->next < count($this->tokens)) {
            if ($this->isPassed('fragment')) {
                $this->keepFragment();
            } else {
                $starts[] = $this->next;
            }

            $this->skipDefinition();
        }

        if (count($starts) !== 1) {
            throw GraphqlUnreadable::atToken($this->token());
        }

        $this->next = $starts[0];

        return $this->operationHere();
    }

    /**
     * Keeps where the fragment that is named here says its type.
     */
    private function keepFragment(): void
    {
        $name = $this->readName();

        if (array_key_exists($name, $this->fragments) || $name === 'on') {
            throw GraphqlUnreadable::atToken($name);
        }

        $this->expect('on');

        $this->fragments[$name] = $this->next;
    }

    /**
     * Goes past the rest of a definition, up to and with the group of its fields.
     */
    private function skipDefinition(): void
    {
        while ($this->token() !== '{') {
            array_key_exists($this->token(), self::CLOSING_MARKS) ? $this->skipGroup() : $this->nextToken();
        }

        $this->skipGroup();
    }

    /**
     * Goes past the group that opens here, with every group in it.
     */
    private function skipGroup(): void
    {
        $closing = [];

        do {
            $token = $this->nextToken();

            if (array_key_exists($token, self::CLOSING_MARKS)) {
                $closing[] = self::CLOSING_MARKS[$token];
            } elseif (in_array($token, self::CLOSING_MARKS, true) && array_pop($closing) !== $token) {
                throw GraphqlUnreadable::atToken($token);
            }
        } while ($closing !== []);
    }

    /**
     * The query or the change that begins here.
     */
    private function operationHere(): GraphqlOperation
    {
        if ($this->token() === '{') {
            return new GraphqlOperation(false, $this->selections());
        }

        $word = $this->nextToken();

        if (! in_array($word, ['query', 'mutation'], true)) {
            throw GraphqlUnreadable::atToken($word);
        }

        if (preg_match(self::NAME, $this->token()) === 1) {
            $this->readName();
        }

        if ($this->token() === '(') {
            $this->readVariables();
        }

        return new GraphqlOperation($word === 'mutation', $this->selections());
    }

    /**
     * Takes the value of each variable from the request, or else the one it has by itself.
     */
    private function readVariables(): void
    {
        $this->expect('(');

        while ($this->token() !== ')') {
            $this->expect('$');

            $name = $this->readName();

            $this->expect(':');

            $this->skipType();

            $value = Option::when($this->isPassed('='), fn () => $this->value());

            if (array_key_exists($name, $this->variables)) {
                $this->values[$name] = $this->variables[$name];
            } elseif ($value->isDefined()) {
                $this->values[$name] = $value->get();
            }
        }

        $this->expect(')');
    }

    /**
     * Goes past the type of a variable, such as [ID!]!.
     */
    private function skipType(): void
    {
        if ($this->isPassed('[')) {
            $this->skipType();

            $this->expect(']');
        } else {
            $this->readName();
        }

        $this->isPassed('!');
    }

    /**
     * What the request reads in the group that opens here.
     *
     * @return list<GraphqlSelection>
     */
    private function selections(): array
    {
        $this->goDeeper();

        $this->expect('{');

        $selections = [];

        while ($this->token() !== '}') {
            if (++$this->selectionCount > self::MAX_SELECTIONS) {
                throw GraphqlUnreadable::tooLarge();
            }

            $selections[] = $this->isPassed('...') ? $this->fragmentHere() : $this->field();
        }

        $this->expect('}');

        $this->depth--;

        if ($selections !== []) {
            return $selections;
        }

        throw GraphqlUnreadable::atToken('}');
    }

    /**
     * Counts one group more, and stops at a request that goes too deep.
     */
    private function goDeeper(): void
    {
        if (++$this->depth > self::MAX_DEPTH) {
            throw GraphqlUnreadable::tooLarge();
        }
    }

    /**
     * What the request reads of one type, written here or in a fragment by its name.
     */
    private function fragmentHere(): GraphqlSelection
    {
        if (in_array($this->token(), ['{', '@'], true)) {
            $this->skipDirectives();

            return new GraphqlSelection('', new None(), [], $this->selections());
        }

        $name = $this->readName();

        if ($name === 'on') {
            return $this->ofType();
        }

        $this->skipDirectives();

        $back = $this->next;

        $this->next = $this->fragments[$name] ?? throw GraphqlUnreadable::atToken($name);

        $fragment = $this->ofType();

        $this->next = $back;

        return $fragment;
    }

    /**
     * What the request reads of records of the type that is named here.
     */
    private function ofType(): GraphqlSelection
    {
        $type = $this->readName();

        $this->skipDirectives();

        return new GraphqlSelection('', new Some($type), [], $this->selections());
    }

    /**
     * A field by the name GitHub gives it, and not by the one of the request.
     */
    private function field(): GraphqlSelection
    {
        $shownAs = $this->readName();
        $name = $shownAs;
        $isRenamed = $this->isPassed(':');

        if ($isRenamed) {
            $name = $this->readName();
        }

        $position = $this->next - 1;
        $arguments = $this->token() === '(' ? $this->arguments() : [];

        $this->skipDirectives();

        $opening = $this->next;
        $selections = $this->token() === '{' ? $this->selections() : [];

        return new GraphqlSelection(
            $name,
            new None(),
            $arguments,
            $selections,
            $position,
            $opening,
            $isRenamed,
            $shownAs,
        );
    }

    /**
     * Goes past the words that say whether something is read at all.
     */
    private function skipDirectives(): void
    {
        while ($this->isPassed('@')) {
            $name = $this->readName();

            if (! in_array($name, self::DIRECTIVES, true)) {
                throw GraphqlUnreadable::atToken($name);
            }

            $this->arguments();
        }
    }

    /**
     * The values by their names in the group that opens here. One whose variable has no value is left out.
     *
     * @return array<string, mixed>
     */
    private function arguments(): array
    {
        $this->goDeeper();

        $arguments = [];
        $mark = $this->nextToken();
        $end = self::CLOSING_MARKS[$mark] ?? throw GraphqlUnreadable::atToken($mark);

        while ($this->token() !== $end) {
            $name = $this->readName();

            $this->expect(':');

            if (array_key_exists($name, $arguments)) {
                throw GraphqlUnreadable::atToken($name);
            }

            if ($this->isWithoutValue()) {
                $this->next += 2;

                continue;
            }

            $arguments[$name] = $this->value();
        }

        $this->expect($end);

        $this->depth--;

        return $arguments;
    }

    /**
     * Whether a variable stands here that has no value.
     */
    private function isWithoutValue(): bool
    {
        $name = $this->tokens[$this->next + 1] ?? '';

        return $this->token() === '$' && ! array_key_exists($name, $this->values);
    }

    /**
     * The value that stands here.
     */
    private function value(): mixed
    {
        return match ($this->token()) {
            '$' => $this->variable(),
            '[' => $this->listed(),
            '{' => $this->arguments(),
            default => self::plain($this->nextToken()),
        };
    }

    /**
     * The value of the variable that is named here.
     */
    private function variable(): mixed
    {
        $this->expect('$');

        $name = $this->readName();

        if (array_key_exists($name, $this->values)) {
            return $this->values[$name];
        }

        throw GraphqlUnreadable::atToken($name);
    }

    /**
     * The values of the list that opens here.
     *
     * @return list<mixed>
     */
    private function listed(): array
    {
        $this->goDeeper();

        $this->expect('[');

        $values = [];

        while ($this->token() !== ']') {
            $values[] = $this->value();
        }

        $this->expect(']');

        $this->depth--;

        return $values;
    }

    /**
     * The value of one token: a text, a number, or a word such as true or OPEN.
     */
    private static function plain(string $token): mixed
    {
        if (preg_match(self::NAME, $token) === 1 && ! in_array($token, ['true', 'false', 'null'], true)) {
            return $token;
        }

        $value = json_decode($token);

        if (json_last_error() === JSON_ERROR_NONE) {
            return $value;
        }

        throw GraphqlUnreadable::atToken($token);
    }

    /**
     * Goes past the token when it stands here; whether it did.
     */
    private function isPassed(string $token): bool
    {
        if ($this->token() !== $token) {
            return false;
        }

        $this->next++;

        return true;
    }

    /**
     * Goes past the token, which has to be this one.
     */
    private function expect(string $token): void
    {
        if (! $this->isPassed($token)) {
            throw GraphqlUnreadable::atToken($this->token());
        }
    }

    /**
     * The name that stands here, and goes past it.
     */
    private function readName(): string
    {
        $token = $this->nextToken();

        if (preg_match(self::NAME, $token) === 1) {
            return $token;
        }

        throw GraphqlUnreadable::atToken($token);
    }

    /**
     * The token that stands here, and goes past it.
     */
    private function nextToken(): string
    {
        return $this->tokens[$this->next++] ?? throw GraphqlUnreadable::atToken('');
    }

    /**
     * The token that is read next; an empty one after the last.
     */
    private function token(): string
    {
        return $this->tokens[$this->next] ?? '';
    }
}
