<?php

declare(strict_types=1);

namespace Tools\GithubCommands;

/**
 * GitHub's public description of its GraphQL API, read far enough to make up a response: the types with their fields, what
 * a type can be, and the words of a choice.
 */
final class GithubSchema
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $fields = [];

    /**
     * @var array<string, list<string>>
     */
    private array $members = [];

    /**
     * @var array<string, list<string>>
     */
    private array $choices = [];

    /**
     * Reads the description, without its comments.
     */
    public function __construct(string $text)
    {
        $plain = implode(preg_split('/""".*?"""/s', $text) ?: []);

        preg_match_all('/^(type|interface|enum) (\w+)([^{]*)\{(.*?)^\}/ms', $plain, $found, PREG_SET_ORDER);

        foreach ($found as [, $word, $name, $contracts, $body]) {
            if ($word === 'enum') {
                preg_match_all('/^\s+(\w+)/m', $body, $words);

                $this->choices[$name] = $words[1];

                continue;
            }

            preg_match_all('/^  (\w+)(?:\(.*?\))?: ([\[\]\w!]+)/ms', $body, $fields);
            preg_match('/implements ([\w &]+)/', $contracts, $implemented);

            $this->fields[$name] = array_combine($fields[1], $fields[2]);

            foreach (array_filter(explode(' & ', trim(implode(array_slice($implemented, 1))))) as $contract) {
                $this->members[$contract][] = $name;
            }
        }

        preg_match_all('/^union (\w+)[^=]*=([\s\w|]+)/m', $plain, $unions, PREG_SET_ORDER);

        foreach ($unions as [, $name, $members]) {
            $this->members[$name] = array_values(array_intersect(
                preg_split('/[\s|]+/', $members, flags: PREG_SPLIT_NO_EMPTY) ?: [],
                array_keys($this->fields),
            ));
        }
    }

    /**
     * The type of the field as GitHub writes it, such as [Label!]!.
     */
    public function typeOf(string $type, string $field): string
    {
        return $this->fields[$type][$field] ?? 'String';
    }

    /**
     * The names of the fields of the type.
     *
     * @param  string  $type
     * @return list<string>
     */
    public function fieldsOf(string $type): array
    {
        return array_keys($this->fields[$type] ?? []);
    }

    /**
     * What a record of the type can be; empty for one that is only itself.
     *
     * @param  string  $type
     * @return list<string>
     */
    public function membersOf(string $type): array
    {
        return $this->members[$type] ?? [];
    }

    /**
     * The words of the choice; empty for another type.
     *
     * @param  string  $type
     * @return list<string>
     */
    public function choicesOf(string $type): array
    {
        return $this->choices[$type] ?? [];
    }
}
