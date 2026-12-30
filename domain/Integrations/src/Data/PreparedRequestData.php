<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\BodyFormat;
use Illuminate\Support\Str;

/**
 * The request of one action with its arguments filled in, and without any sign-in: what is shown before it is sent is
 * what is sent.
 */
final class PreparedRequestData extends JournalData
{
    /**
     * A name that stands on one line, so nothing in it can pass for a value.
     */
    private const string NAME = '/\A\w+\z/';

    /**
     * Every way a text can go on to its next line.
     */
    private const string LINE_BREAK = '/\R/u';

    private const string INDENT = '    ';

    /**
     * @param  ActionMethod  $method
     * @param  string  $target  the path below the service's address, or the name of the remote tool
     * @param  BodyFormat  $format
     * @param  list<string>  $query  each name with its value, encoded as they are sent
     * @param  array<string, string>  $headers
     * @param  array<array-key, mixed>  $body
     */
    public function __construct(
        public readonly ActionMethod $method,
        public readonly string $target,
        public readonly BodyFormat $format,
        public readonly array $query = [],
        public readonly array $headers = [],
        public readonly array $body = [],
    ) {}

    /**
     * The path with its query, as it is sent.
     */
    public function pathWithQuery(): string
    {
        if ($this->query === []) {
            return $this->target;
        }

        return $this->target.'?'.implode('&', $this->query);
    }

    /**
     * Everything that is sent to the address except the sign-in, as a user reads it: the first line and the headers, then
     * the body.
     */
    public function toText(string $address): string
    {
        $head = [$this->firstLineTo($address)];

        foreach ($this->headers as $name => $value) {
            $head[] = "{$name}: {$value}";
        }

        $text = implode("\n", $head);

        if ($this->body === []) {
            return $text;
        }

        if ($this->hasTextOfLines()) {
            return $text."\n\n".$this->bodyInLines();
        }

        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

        return $text."\n\n".json_encode($this->body, $flags);
    }

    /**
     * Whether the body holds only texts and one of them has several lines, which JSON writes as one long line.
     */
    private function hasTextOfLines(): bool
    {
        return array_all($this->body, self::isNamedText(...))
            && array_any($this->body, self::hasLineBreak(...));
    }

    /**
     * The body with each text below its name. Its lines are indented, so no text can pass for another name.
     */
    private function bodyInLines(): string
    {
        $texts = [];

        foreach ($this->body as $name => $value) {
            $lines = Str::of($value)->replaceMatches(self::LINE_BREAK, "\n".self::INDENT);

            $texts[] = "{$name}:\n".self::INDENT.$lines;
        }

        return implode("\n\n", $texts);
    }

    /**
     * The method with the whole address it goes to, or the address of the server with the name of its tool.
     */
    private function firstLineTo(string $address): string
    {
        if ($this->method->is(ActionMethod::Tool)) {
            return "{$address} {$this->target}";
        }

        return "{$this->method->value} {$address}{$this->pathWithQuery()}";
    }

    /**
     * Whether the other request sends exactly the same.
     */
    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /**
     * Whether the value is text under a name that reads as one.
     */
    private static function isNamedText(mixed $value, int|string $name): bool
    {
        return is_string($value) && preg_match(self::NAME, (string) $name) === 1;
    }

    /**
     * Whether the text has several lines.
     */
    private static function hasLineBreak(string $value): bool
    {
        return preg_match(self::LINE_BREAK, $value) === 1;
    }
}
