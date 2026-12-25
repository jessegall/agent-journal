<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One name the code declares: its declaration type, the name, where it is declared, and whether it names an action (a
 * method returning nothing, a step, command, listener or job), a question, an event, a name a vendor type gives, a format of
 * the records a find gives, or an object.
 */
final readonly class DeclaredName
{
    private string $wordList;

    public function __construct(
        public string $declarationType,
        public string $name,
        public string $location,
        public string $role = 'thing',
        // The full name of the type a type or member name belongs to, which the renamers take; none for a local name.
        public string $owner = '',
    ) {
        $this->wordList = implode(' ', NameWordSplitter::of($name));
    }

    /**
     * @return list<string>
     */
    public function words(): array
    {
        if ($this->wordList === '') {
            return [];
        }

        return explode(' ', $this->wordList);
    }

    /**
     * @return string
     */
    public function firstWord(): string
    {
        return substr($this->wordList, 0, strcspn($this->wordList, ' '));
    }
}
