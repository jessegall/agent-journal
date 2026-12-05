<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Exceptions\ProfileDraftRefused;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

final class DraftExpectations extends Dto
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
        $revisions = [];

        foreach ($options as $option) {
            $pieces = explode('=', $option, 2);
            $key = ProfileKey::fromString($pieces[0]);
            $revision = Option::fromArraysValue($pieces, 1)->getOrElse('');

            if (! ctype_digit($revision) || array_key_exists($key->key, $revisions)) {
                throw ProfileDraftRefused::invalidExpectation($option);
            }

            $revisions[$key->key] = new ExpectedDraftRevision($key, (int) $revision);
        }

        return new self(array_values($revisions));
    }

    public function revisionOf(ProfileKey $profile): int
    {
        foreach ($this->revisions as $expected) {
            if ($expected->profile->key === $profile->key) {
                return $expected->revision;
            }
        }

        return 0;
    }
}
