<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\AccountLimitsData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Data\AccountAgentsData;
use Domain\Core\Agents\Data\AccountBusyData;
use Domain\Core\Agents\Data\AccountCardData;
use Domain\Core\Agents\Data\AccountSharingData;
use Domain\Core\Agents\Data\AccountSignInData;

/**
 * Builds a AccountCardData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class AccountCardDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['id', 'name', 'mark', 'line', 'agents', 'audience'];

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
     * The builder with the mark set.
     *
     * @param  DriverMarkData  $mark
     * @return self
     */
    public function mark(DriverMarkData $mark): self
    {
        return $this->with('mark', $mark);
    }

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
     * The builder with the account limits set.
     *
     * @param  Option<AccountLimitsData>|AccountLimitsData  $accountLimits
     * @return self
     */
    public function accountLimits(mixed $accountLimits): self
    {
        return $this->with('accountLimits', $accountLimits);
    }

    /**
     * The builder with the agents set.
     *
     * @param  AccountAgentsData  $agents
     * @return self
     */
    public function agents(AccountAgentsData $agents): self
    {
        return $this->with('agents', $agents);
    }

    /**
     * The builder with the audience set.
     *
     * @param  string  $audience
     * @return self
     */
    public function audience(string $audience): self
    {
        return $this->with('audience', $audience);
    }

    /**
     * The builder with the sign in set.
     *
     * @param  Option<AccountSignInData>|AccountSignInData  $signIn
     * @return self
     */
    public function signIn(mixed $signIn): self
    {
        return $this->with('signIn', $signIn);
    }

    /**
     * The builder with the busy set.
     *
     * @param  Option<AccountBusyData>|AccountBusyData  $busy
     * @return self
     */
    public function busy(mixed $busy): self
    {
        return $this->with('busy', $busy);
    }

    /**
     * The builder with the context menu set.
     *
     * @param  Option<MenuReferenceData>|MenuReferenceData  $contextMenu
     * @return self
     */
    public function contextMenu(mixed $contextMenu): self
    {
        return $this->with('contextMenu', $contextMenu);
    }

    /**
     * The builder with the sharing set.
     *
     * @param  Option<AccountSharingData>|AccountSharingData  $sharing
     * @return self
     */
    public function sharing(mixed $sharing): self
    {
        return $this->with('sharing', $sharing);
    }

    /**
     * The builder with the rename url set.
     *
     * @param  Option<string>|string  $renameUrl
     * @return self
     */
    public function renameUrl(mixed $renameUrl): self
    {
        return $this->with('renameUrl', $renameUrl);
    }

    /**
     * The AccountCardData of the values set; refused while a required value is missing.
     *
     * @return AccountCardData
     *
     * @throws BuildIncomplete
     */
    public function build(): AccountCardData
    {
        return $this->built(AccountCardData::class, self::REQUIRED);
    }
}
