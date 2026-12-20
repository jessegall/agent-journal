<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\BodyFormat;

/**
 * The request of one action with its arguments filled in, and without any sign-in: what is shown before it is sent is
 * what is sent.
 */
final class PreparedRequestData extends JournalData
{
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

        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

        return $text."\n\n".json_encode($this->body, $flags);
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
}
