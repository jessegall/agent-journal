<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\UserItemData;

/**
 * Builds a UserItemData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class UserItemDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['id', 'name', 'email', 'firstName', 'role'];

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
     * The builder with the name set.
     *
     * @param  string  $name
     * @return self
     */
    public function name(string $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The builder with the email set.
     *
     * @param  string  $email
     * @return self
     */
    public function email(string $email): self
    {
        return $this->with('email', $email);
    }

    /**
     * The builder with the first name set.
     *
     * @param  string  $firstName
     * @return self
     */
    public function firstName(string $firstName): self
    {
        return $this->with('firstName', $firstName);
    }

    /**
     * The builder with the role set.
     *
     * @param  string  $role
     * @return self
     */
    public function role(string $role): self
    {
        return $this->with('role', $role);
    }

    /**
     * The builder with the is you set.
     *
     * @param  bool  $isYou
     * @return self
     */
    public function isYou(bool $isYou): self
    {
        return $this->with('isYou', $isYou);
    }

    /**
     * The builder with the joined on set.
     *
     * @param  Option<string>|string  $joinedOn
     * @return self
     */
    public function joinedOn(mixed $joinedOn): self
    {
        return $this->with('joinedOn', $joinedOn);
    }

    /**
     * The builder with the belongings set.
     *
     * @param  Option<string>|string  $belongings
     * @return self
     */
    public function belongings(mixed $belongings): self
    {
        return $this->with('belongings', $belongings);
    }

    /**
     * The builder with the join href set.
     *
     * @param  Option<string>|string  $joinHref
     * @return self
     */
    public function joinHref(mixed $joinHref): self
    {
        return $this->with('joinHref', $joinHref);
    }

    /**
     * The builder with the change role set.
     *
     * @param  Option<PageActionData>|PageActionData  $changeRole
     * @return self
     */
    public function changeRole(mixed $changeRole): self
    {
        return $this->with('changeRole', $changeRole);
    }

    /**
     * The builder with the delete set.
     *
     * @param  Option<PageActionData>|PageActionData  $delete
     * @return self
     */
    public function delete(mixed $delete): self
    {
        return $this->with('delete', $delete);
    }

    /**
     * The UserItemData of the values set; refused while a required value is missing.
     *
     * @return UserItemData
     *
     * @throws BuildIncomplete
     */
    public function build(): UserItemData
    {
        return $this->built(UserItemData::class, self::REQUIRED);
    }
}
