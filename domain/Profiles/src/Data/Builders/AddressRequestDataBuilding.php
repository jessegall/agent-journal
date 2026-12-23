<?php

declare(strict_types=1);

namespace Domain\Profiles\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Profiles\Data\AddressRequestData;
use Domain\Profiles\Enums\AddressRequestStatus;

/**
 * Builds a AddressRequestData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class AddressRequestDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'id',
        'profileId',
        'profileName',
        'requesterActorId',
        'requesterName',
        'reason',
        'status',
    ];

    /**
     * The builder with the id set.
     *
     * @param  string  $id
     * @return self
     */
    public function id(string $id): self
    {
        return $this->with('id', $id);
    }

    /**
     * The builder with the profile id set.
     *
     * @param  string  $profileId
     * @return self
     */
    public function profileId(string $profileId): self
    {
        return $this->with('profileId', $profileId);
    }

    /**
     * The builder with the profile name set.
     *
     * @param  string  $profileName
     * @return self
     */
    public function profileName(string $profileName): self
    {
        return $this->with('profileName', $profileName);
    }

    /**
     * The builder with the requester actor id set.
     *
     * @param  string  $requesterActorId
     * @return self
     */
    public function requesterActorId(string $requesterActorId): self
    {
        return $this->with('requesterActorId', $requesterActorId);
    }

    /**
     * The builder with the requester name set.
     *
     * @param  string  $requesterName
     * @return self
     */
    public function requesterName(string $requesterName): self
    {
        return $this->with('requesterName', $requesterName);
    }

    /**
     * The builder with the addresses set.
     *
     * @param  list<string>  $addresses
     * @return self
     */
    public function addresses(array $addresses): self
    {
        return $this->with('addresses', $addresses);
    }

    /**
     * The builder with the reason set.
     *
     * @param  string  $reason
     * @return self
     */
    public function reason(string $reason): self
    {
        return $this->with('reason', $reason);
    }

    /**
     * The builder with the status set.
     *
     * @param  AddressRequestStatus  $status
     * @return self
     */
    public function status(AddressRequestStatus $status): self
    {
        return $this->with('status', $status);
    }

    /**
     * The builder with the allow set.
     *
     * @param  Option<PageActionData>|PageActionData  $allow
     * @return self
     */
    public function allow(mixed $allow): self
    {
        return $this->with('allow', $allow);
    }

    /**
     * The builder with the deny set.
     *
     * @param  Option<PageActionData>|PageActionData  $deny
     * @return self
     */
    public function deny(mixed $deny): self
    {
        return $this->with('deny', $deny);
    }

    /**
     * The AddressRequestData of the values set; refused while a required value is missing.
     *
     * @return AddressRequestData
     *
     * @throws BuildIncomplete
     */
    public function build(): AddressRequestData
    {
        return $this->built(AddressRequestData::class, self::REQUIRED);
    }
}
