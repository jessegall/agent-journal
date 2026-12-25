<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use Domain\Integrations\Dto\GraphqlOperation;
use Domain\Integrations\Dto\GraphqlSelection;
use stdClass;

/**
 * Gives an issue or a pull request that moved to another repository as one that is not there, in the words GitHub has for
 * that, so the two cannot be told apart.
 */
final readonly class MovedRecordReader
{
    /**
     * What GitHub calls the record a field of a repository looks up by its number.
     */
    private const array SUBJECTS = [
        'issue' => 'an Issue',
        'issueOrPullRequest' => 'an issue or pull request',
        'pullRequest' => 'a PullRequest',
    ];

    private const string NOT_FOUND = 'NOT_FOUND';

    /**
     * @param  list<string>  $names  the repositories a record may stand in, in small letters
     */
    private function __construct(private stdClass $response, private array $names) {}

    /**
     * The response with each record that moved left out; a response that holds no records stays as it is.
     *
     * @param  string  $response
     * @param  GraphqlOperation  $operation
     * @param  list<string>  $names
     * @return string
     */
    public static function withoutMoved(string $response, GraphqlOperation $operation, array $names): string
    {
        $values = json_decode($response, flags: JSON_BIGINT_AS_STRING);

        if (! $values instanceof stdClass || ! ($values->data ?? null) instanceof stdClass) {
            return $response;
        }

        $reading = new self($values, $names);

        foreach ($operation->selections as $repository) {
            foreach (self::fieldsOf($repository) as $field) {
                $reading->hide($repository, $field);
            }
        }

        return json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * The fields of a repository that look something up by its number, also those of one type alone.
     *
     * @param  GraphqlSelection  $repository
     * @return list<GraphqlSelection>
     */
    private static function fieldsOf(GraphqlSelection $repository): array
    {
        $fields = [];

        foreach ($repository->selections as $selection) {
            if ($selection->isFragment()) {
                array_push($fields, ...self::fieldsOf($selection));
            } elseif (array_key_exists($selection->name, self::SUBJECTS)) {
                $fields[] = $selection;
            }
        }

        return $fields;
    }

    /**
     * Leaves the record of the field out when it moved, and says of one that is not there the same as of one that moved.
     */
    private function hide(GraphqlSelection $repository, GraphqlSelection $field): void
    {
        $path = [$repository->shownAs, $field->shownAs];
        $found = $this->response->data->{$path[0]} ?? null;
        $record = $found->{$path[1]} ?? null;

        if ($record instanceof stdClass && $this->isMoved($record, $found)) {
            $found->{$path[1]} = null;
            $this->response->errors[] = (object) ['type' => self::NOT_FOUND, 'path' => $path];
        }

        $number = json_encode($field->arguments['number'] ?? null);
        $subject = self::SUBJECTS[$field->name];

        foreach ($this->response->errors ?? [] as $index => $error) {
            if (($error->type ?? null) === self::NOT_FOUND && ($error->path ?? null) === $path) {
                $this->response->errors[$index] = (object) [
                    'type' => self::NOT_FOUND,
                    'path' => $path,
                    'message' => "Could not resolve to {$subject} with the number of {$number}.",
                ];
            }
        }
    }

    /**
     * Whether the record says that it stands in another repository than the one it was looked up in.
     */
    private function isMoved(stdClass $record, stdClass $repository): bool
    {
        $address = $record->{GraphqlWalker::REPOSITORY}->nameWithOwner ?? null;
        $names = [...$this->names, mb_strtolower((string) ($repository->{GraphqlWalker::NAME} ?? ''))];

        return is_string($address) && ! in_array(mb_strtolower($address), $names, true);
    }
}
