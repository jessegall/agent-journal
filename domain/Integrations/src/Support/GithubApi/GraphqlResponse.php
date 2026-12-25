<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use Domain\Integrations\Dto\GithubJson;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use stdClass;

/**
 * Checks where the issues and pull requests in GitHub's response stand, and removes what the journal added for that.
 */
final class GraphqlResponse
{
    /**
     * Where a record stands that does not say it, which is no name of a repository.
     */
    private const string NOWHERE = '?';

    /**
     * The names of the repositories an issue may stand in, in small letters.
     *
     * @var list<string>
     */
    private array $names;

    /**
     * Where the issues and pull requests stand, and NOWHERE for one that does not say.
     *
     * @var list<string>
     */
    private array $repositories = [];

    /**
     * @param  list<string>  $names
     */
    private function __construct(array $names)
    {
        $this->names = $names;
    }

    /**
     * The response without what the journal added to it.
     *
     * @param  string  $response
     * @param  list<string>  $names  the repositories the request may reach
     * @return string
     *
     * @throws IntegrationAccountRefused when something in it stands in another repository, such as an issue that moved
     */
    public static function checked(string $response, array $names): string
    {
        if (! json_validate($response)) {
            throw IntegrationAccountRefused::recordsNotListed();
        }

        $json = GithubJson::read($response);
        $reading = new self($names);

        $reading->removeFrom($json->value);

        if (array_diff($reading->repositories, $reading->names) !== []) {
            throw IntegrationAccountRefused::recordsNotListed();
        }

        return $json->text();
    }

    /**
     * Keeps every repository and name in the value and removes them from it.
     */
    private function removeFrom(mixed $value): void
    {
        if ($value instanceof stdClass) {
            $this->removeFromSearch($value);
            $this->removeFromRecord($value);
            $this->removeFrom(get_object_vars($value));
        }

        if (is_array($value)) {
            array_walk($value, $this->removeFrom(...));
        }
    }

    /**
     * Removes what the journal had a search say of itself, and how many it found when none of its results says where it
     * stands, as nobody checked the count then.
     */
    private function removeFromSearch(stdClass $search): void
    {
        if (! self::isGiven($search, GraphqlWalker::FOUND)) {
            return;
        }

        unset($search->{GraphqlWalker::FOUND});

        if (self::isAnyPlaced($search)) {
            return;
        }

        foreach (array_keys(array_filter(get_object_vars($search), is_int(...))) as $name) {
            unset($search->{$name});
        }
    }

    /**
     * Whether the record holds the field, also without a value.
     */
    private static function isGiven(stdClass $record, string $field): bool
    {
        return array_key_exists($field, get_object_vars($record));
    }

    /**
     * Whether a record in the value says which repository it stands in.
     */
    private static function isAnyPlaced(mixed $value): bool
    {
        if ($value instanceof stdClass) {
            return self::isGiven($value, GraphqlWalker::REPOSITORY) || self::isAnyPlaced(get_object_vars($value));
        }

        return is_array($value) && array_any($value, self::isAnyPlaced(...));
    }

    /**
     * The name in small letters; empty for a record GitHub gives without one.
     *
     * @param  mixed  $name
     * @return list<string>
     */
    private static function namesIn(mixed $name): array
    {
        if (! is_string($name)) {
            return [];
        }

        return [mb_strtolower($name)];
    }

    /**
     * Keeps the repository and the name the record gives, and removes them from it.
     */
    private function removeFromRecord(stdClass $record): void
    {
        if (self::isGiven($record, GraphqlWalker::REPOSITORY)) {
            $repository = $record->{GraphqlWalker::REPOSITORY}->nameWithOwner ?? self::NOWHERE;

            $this->repositories[] = mb_strtolower($repository);

            unset($record->{GraphqlWalker::REPOSITORY});
        }

        if (self::isGiven($record, GraphqlWalker::NAME)) {
            $this->names = [...$this->names, ...self::namesIn($record->{GraphqlWalker::NAME})];

            unset($record->{GraphqlWalker::NAME});
        }
    }
}
