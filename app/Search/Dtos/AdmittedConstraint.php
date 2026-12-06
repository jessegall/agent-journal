<?php

declare(strict_types=1);

namespace App\Search\Dtos;

use App\Shell\Dtos\AllowedNameList;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Dto;

/**
 * What the reader's grant admits of one source, compiled once per batch: the record ids, views, fields and
 * passages it may see. A provider intersects them with its read scope before it matches, scores or quotes.
 */
final class AdmittedConstraint extends Dto
{
    public function __construct(
        public readonly AllowedNameList $recordIds,
        public readonly AllowedNameList $views,
        public readonly AllowedNameList $fields,
        public readonly AllowedNameList $passages,
    ) {}

    public static function unrestricted(): self
    {
        return new self(AllowedNameList::all(), AllowedNameList::all(), AllowedNameList::all(), AllowedNameList::all());
    }

    public function admitsRecord(string $id): bool
    {
        return $this->recordIds->admits($id);
    }

    public function admitsField(string $field): bool
    {
        return $this->fields->admits($field);
    }

    /**
     * The query narrowed to the records the grant admits; all of them when it restricts none.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public function applyTo(Builder $query): Builder
    {
        if ($this->recordIds->isRestricted()) {
            $query->whereKey($this->recordIds->names());
        }

        return $query;
    }

    public function hasNothingAdmitted(): bool
    {
        return $this->recordIds->hasNoneAllowed() || $this->views->hasNoneAllowed();
    }
}
