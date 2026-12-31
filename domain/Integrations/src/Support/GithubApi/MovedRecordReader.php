<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\Option;
use Domain\Integrations\Dto\GithubJson;
use Domain\Integrations\Dto\GraphqlOperation;
use Domain\Integrations\Dto\GraphqlSelection;
use Illuminate\Support\Arr;
use stdClass;

/**
 * Gives an issue or a pull request that moved to another repository as one that is not there, in the words GitHub has for
 * that, so both give the same.
 */
final readonly class MovedRecordReader
{
    /**
     * The fields of a repository that look a record up by its number, with the words for what they look up.
     */
    private const array SUBJECTS = [
        'issue' => 'integrations.github_words.an_issue',
        'issueOrPullRequest' => 'integrations.github_words.either',
        'pullRequest' => 'integrations.github_words.a_pull_request',
    ];

    private const string NOT_FOUND = 'NOT_FOUND';

    /**
     * @param  stdClass  $response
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
        $json = GithubJson::read($response);

        foreach ($json->record()->filter(self::holdsRecords(...)) as $values) {
            $reading = new self($values, $names);

            foreach (self::fieldsIn($operation->selections, ['repository']) as $repository) {
                foreach (self::fieldsIn($repository->selections, array_keys(self::SUBJECTS)) as $field) {
                    $reading->hide($repository, $field);
                }
            }

            return $json->text();
        }

        return $response;
    }

    /**
     * Whether GitHub gave something in the response.
     */
    private static function holdsRecords(stdClass $response): bool
    {
        return ($response->data ?? null) instanceof stdClass;
    }

    /**
     * The fields with one of the names, also those in a fragment.
     *
     * @param  list<GraphqlSelection>  $selections
     * @param  list<string>  $names
     * @return list<GraphqlSelection>
     */
    private static function fieldsIn(array $selections, array $names): array
    {
        $fields = [];

        foreach ($selections as $selection) {
            if ($selection->isFragment()) {
                $fields = [...$fields, ...self::fieldsIn($selection->selections, $names)];
            }

            if (in_array($selection->name, $names, true)) {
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

        $missing = self::missing($field, $path);

        if ($record instanceof stdClass && $this->isMoved($record, $found)) {
            $found->{$path[1]} = null;

            $this->response->errors[] = $missing;
        }

        $errors = Arr::wrap($this->response->errors ?? null);

        foreach (array_keys(array_filter($errors, self::isMissingAt(?, $path))) as $index) {
            $this->response->errors[$index] = $missing;
        }
    }

    /**
     * Whether GitHub says that nothing is there for the field at the path.
     *
     * @param  mixed  $error
     * @param  list<string>  $path
     * @return bool
     */
    private static function isMissingAt(mixed $error, array $path): bool
    {
        return ($error->type ?? null) === self::NOT_FOUND && ($error->path ?? null) === $path;
    }

    /**
     * What GitHub says of a record that is not there, without the place in the request.
     *
     * @param  GraphqlSelection  $field
     * @param  list<string>  $path
     * @return stdClass
     */
    private static function missing(GraphqlSelection $field, array $path): stdClass
    {
        return (object) [
            'type' => self::NOT_FOUND,
            'path' => $path,
            'message' => __('integrations.github_words.unresolved', [
                'subject' => __(self::SUBJECTS[$field->name]),
                'number' => json_encode($field->argument('number')),
            ]),
        ];
    }

    /**
     * Whether the record says that it stands in another repository than the one it was looked up in.
     */
    private function isMoved(stdClass $record, stdClass $repository): bool
    {
        $address = Option::fromValue($record->{GraphqlWalker::REPOSITORY}->nameWithOwner ?? null)->map(mb_strtolower(...));
        $name = Option::fromValue($repository->{GraphqlWalker::NAME} ?? null)->map(mb_strtolower(...));

        return $address->filterNot(in_array(?, [...$this->names, ...$name], true))->isDefined();
    }
}
