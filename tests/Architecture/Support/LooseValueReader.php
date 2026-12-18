<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Reads whether a parameter of a model's constructor or change method takes a loose value.
 */
final readonly class LooseValueReader
{
    /**
     * Whether the parameter is a loose value: no record, no list of them, no Option and no Data or Dto.
     */
    public static function isLooseValue(Param $parameter): bool
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return ! in_array($type->toLowerString(), ['array', 'iterable'], true);
        }

        if (! $type instanceof Name) {
            return false;
        }

        $class = DomainDependencyReader::fullNameOf($type);

        if (! ParsedFile::isLoadable($class)) {
            return false;
        }

        $isRecord = ParsedFile::matchesType($class, Model::class)
            || ParsedFile::matchesType($class, Actor::class)
            || ParsedFile::matchesType($class, RecordReference::class)
            || ParsedFile::matchesType($class, JournalResource::class);

        $isWrapper = ParsedFile::matchesType($class, Option::class)
            || ParsedFile::matchesType($class, JournalData::class)
            || ParsedFile::matchesType($class, JournalDto::class);

        return ! $isRecord && ! $isWrapper;
    }
}
