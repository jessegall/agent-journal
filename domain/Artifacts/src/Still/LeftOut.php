<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What a screen does not show, each of them once.
 */
final class LeftOut
{
    private const int NOTE_LIMIT = 20;

    private const int NAME_LIMIT = 60;

    /**
     * @var array<string, LeftOutNote>
     */
    private array $notes = [];

    /**
     * @param  LeftOutReason  $reason
     * @param  string  ...$names
     * @return void
     */
    public function add(LeftOutReason $reason, string ...$names): void
    {
        $short = array_map($this->short(...), array_values($names));

        $this->notes[implode("\n", [$reason->value, ...$short])] ??= new LeftOutNote($reason, $short);
    }

    /**
     * Notes that an address is not loaded, by its host when it has one.
     */
    public function address(string $address): void
    {
        $host = parse_url($address, PHP_URL_HOST);
        $named = is_string($host) ? $host : $address;

        $this->add(LeftOutReason::Address, $named);
    }

    /**
     * The first notes.
     *
     * @return list<LeftOutNote>
     */
    public function notes(): array
    {
        return array_slice(array_values($this->notes), 0, self::NOTE_LIMIT);
    }

    /**
     * How many notes stand beyond the first ones.
     */
    public function more(): int
    {
        return max(0, count($this->notes) - self::NOTE_LIMIT);
    }

    /**
     * The name on one line, cut to a length that fits a message.
     */
    private function short(string $name): string
    {
        $plain = (string) preg_replace('/[\x00-\x20<>]+/', ' ', $name);

        if (strlen($plain) <= self::NAME_LIMIT) {
            return $plain;
        }

        return Utf8::start($plain, self::NAME_LIMIT).'…';
    }
}
