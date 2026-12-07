<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

final class DraftExpectation extends Dto
{
    /**
     * @param  list<ExpectedDraftRevision>  $revisions
     */
    public function __construct(public readonly array $revisions = []) {}

    /**
     * @param  list<string>  $options
     */
    public static function fromOptions(array $options): self
    {
        $revisions = self::expectedRevisions($options);

        return new self($revisions);
    }

    public function revisionOf(StartProfileKey $profile): int
    {
        foreach ($this->revisions as $expected) {
            if ($this->namesRequestedProfile($expected, $profile)) {
                return $expected->revision;
            }
        }

        return 0;
    }

    /**
     * @param  list<string>  $options
     * @return list<ExpectedDraftRevision>
     */
    private static function expectedRevisions(array $options): array
    {
        $revisions = [];

        foreach ($options as $option) {
            $pieces = explode('=', $option, 2);
            $key = StartProfileKey::fromString($pieces[0]);
            $revision = Option::fromArraysValue($pieces, 1)->getOrElse('');

            if (self::hasInvalidRevision($revision, $key, $revisions)) {
                throw ProfileDraftRefused::invalidExpectation($option);
            }

            $revisions[$key->key] = new ExpectedDraftRevision($key, (int) $revision);
        }

        return array_values($revisions);
    }

    private function namesRequestedProfile(
        \Domain\Profiles\Dtos\ExpectedDraftRevision $expected,
        \App\Sessions\Support\StartProfileKey $profile,
    ): bool
    {
        return $expected->profile->key === $profile->key;
    }

    /** @param  array<array-key, mixed>  $revisions */
    private static function hasInvalidRevision(
        string $revision,
        \App\Sessions\Support\StartProfileKey $key,
        array $revisions,
    ): bool
    {
        return ! ctype_digit($revision) || array_key_exists($key->key, $revisions);
    }
}
