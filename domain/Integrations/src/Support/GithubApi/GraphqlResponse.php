<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use JsonException;
use stdClass;

/**
 * Checks where the issues and pull requests in GitHub's response stand, and removes what the journal added for that.
 */
final class GraphqlResponse
{
    /**
     * The names of the repositories an issue may stand in, in small letters.
     *
     * @var list<string>
     */
    private array $names;

    /**
     * Where the issues and pull requests stand; an empty text for one that does not say.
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
        try {
            $values = json_decode($response, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException) {
            throw IntegrationAccountRefused::recordsNotListed();
        }

        $reading = new self($names);

        $reading->removeFrom($values);

        if (array_diff($reading->repositories, $reading->names) !== []) {
            throw IntegrationAccountRefused::recordsNotListed();
        }

        return json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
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
        if (! property_exists($search, GraphqlWalker::FOUND)) {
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
     * Whether a record in the value says which repository it stands in.
     */
    private static function isAnyPlaced(mixed $value): bool
    {
        if ($value instanceof stdClass) {
            return property_exists($value, GraphqlWalker::REPOSITORY) || self::isAnyPlaced(get_object_vars($value));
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
        if (property_exists($record, GraphqlWalker::REPOSITORY)) {
            $this->repositories[] = mb_strtolower((string) ($record->{GraphqlWalker::REPOSITORY}->nameWithOwner ?? ''));

            unset($record->{GraphqlWalker::REPOSITORY});
        }

        if (property_exists($record, GraphqlWalker::NAME)) {
            $this->names = [...$this->names, ...self::namesIn($record->{GraphqlWalker::NAME})];

            unset($record->{GraphqlWalker::NAME});
        }
    }
}
