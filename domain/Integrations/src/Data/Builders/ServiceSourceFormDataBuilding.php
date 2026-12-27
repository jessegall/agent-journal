<?php

declare(strict_types=1);

namespace Domain\Integrations\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Integrations\Data\ServiceSourceFormData;

/**
 * Builds a ServiceSourceFormData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ServiceSourceFormDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'line',
        'label',
        'placeholder',
        'fileLabel',
        'addressLabel',
        'addressHint',
        'submit',
        'cancel',
        'readHref',
    ];

    /**
     * The builder with the line set.
     *
     * @param  string  $line
     * @return self
     */
    public function line(string $line): self
    {
        return $this->with('line', $line);
    }

    /**
     * The builder with the label set.
     *
     * @param  string  $label
     * @return self
     */
    public function label(string $label): self
    {
        return $this->with('label', $label);
    }

    /**
     * The builder with the placeholder set.
     *
     * @param  string  $placeholder
     * @return self
     */
    public function placeholder(string $placeholder): self
    {
        return $this->with('placeholder', $placeholder);
    }

    /**
     * The builder with the takes specification set.
     *
     * @param  bool  $takesSpecification
     * @return self
     */
    public function takesSpecification(bool $takesSpecification): self
    {
        return $this->with('takesSpecification', $takesSpecification);
    }

    /**
     * The builder with the file label set.
     *
     * @param  string  $fileLabel
     * @return self
     */
    public function fileLabel(string $fileLabel): self
    {
        return $this->with('fileLabel', $fileLabel);
    }

    /**
     * The builder with the address label set.
     *
     * @param  string  $addressLabel
     * @return self
     */
    public function addressLabel(string $addressLabel): self
    {
        return $this->with('addressLabel', $addressLabel);
    }

    /**
     * The builder with the address hint set.
     *
     * @param  string  $addressHint
     * @return self
     */
    public function addressHint(string $addressHint): self
    {
        return $this->with('addressHint', $addressHint);
    }

    /**
     * The builder with the submit set.
     *
     * @param  string  $submit
     * @return self
     */
    public function submit(string $submit): self
    {
        return $this->with('submit', $submit);
    }

    /**
     * The builder with the cancel set.
     *
     * @param  string  $cancel
     * @return self
     */
    public function cancel(string $cancel): self
    {
        return $this->with('cancel', $cancel);
    }

    /**
     * The builder with the read href set.
     *
     * @param  string  $readHref
     * @return self
     */
    public function readHref(string $readHref): self
    {
        return $this->with('readHref', $readHref);
    }

    /**
     * The builder with the given set.
     *
     * @param  Option<string>|string  $given
     * @return self
     */
    public function given(mixed $given): self
    {
        return $this->with('given', $given);
    }

    /**
     * The ServiceSourceFormData of the values set; refused while a required value is missing.
     *
     * @return ServiceSourceFormData
     *
     * @throws BuildIncomplete
     */
    public function build(): ServiceSourceFormData
    {
        return $this->built(ServiceSourceFormData::class, self::REQUIRED);
    }
}
