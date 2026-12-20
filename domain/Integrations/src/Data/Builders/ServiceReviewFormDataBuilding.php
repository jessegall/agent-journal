<?php

declare(strict_types=1);

namespace Domain\Integrations\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceReviewFormData;

/**
 * Builds a ServiceReviewFormData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ServiceReviewFormDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'nameLabel',
        'name',
        'addressLabel',
        'address',
        'chosen',
        'searchLabel',
        'allLabel',
        'noneLabel',
        'note',
        'submit',
        'saveHref',
    ];

    /**
     * The builder with the name label set.
     */
    public function nameLabel(string $nameLabel): self
    {
        return $this->with('nameLabel', $nameLabel);
    }

    /**
     * The builder with the name set.
     */
    public function name(string $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The builder with the address label set.
     */
    public function addressLabel(string $addressLabel): self
    {
        return $this->with('addressLabel', $addressLabel);
    }

    /**
     * The builder with the address set.
     */
    public function address(string $address): self
    {
        return $this->with('address', $address);
    }

    /**
     * The builder with the chosen set.
     */
    public function chosen(ActionChoiceData $chosen): self
    {
        return $this->with('chosen', $chosen);
    }

    /**
     * The builder with the search label set.
     */
    public function searchLabel(string $searchLabel): self
    {
        return $this->with('searchLabel', $searchLabel);
    }

    /**
     * The builder with the all label set.
     */
    public function allLabel(string $allLabel): self
    {
        return $this->with('allLabel', $allLabel);
    }

    /**
     * The builder with the none label set.
     */
    public function noneLabel(string $noneLabel): self
    {
        return $this->with('noneLabel', $noneLabel);
    }

    /**
     * The builder with the note set.
     */
    public function note(string $note): self
    {
        return $this->with('note', $note);
    }

    /**
     * The builder with the submit set.
     */
    public function submit(string $submit): self
    {
        return $this->with('submit', $submit);
    }

    /**
     * The builder with the save href set.
     */
    public function saveHref(string $saveHref): self
    {
        return $this->with('saveHref', $saveHref);
    }

    /**
     * The ServiceReviewFormData of the values set; refused while a required value is missing.
     *
     * @return ServiceReviewFormData
     *
     * @throws BuildIncomplete
     */
    public function build(): ServiceReviewFormData
    {
        return $this->built(ServiceReviewFormData::class, self::REQUIRED);
    }
}
