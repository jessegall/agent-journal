<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\AccountLimitsData;
use App\Http\Data\UsageData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Data\ChatAgentChoicesData;
use Domain\Chat\Data\ChatAgentData;

/**
 * Builds a ChatAgentData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ChatAgentDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['actorId', 'name', 'mark', 'line', 'href'];

    /**
     * The builder with the actor id set.
     *
     * @param  string  $actorId
     * @return self
     */
    public function actorId(string $actorId): self
    {
        return $this->with('actorId', $actorId);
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
     * The builder with the href set.
     *
     * @param  string  $href
     * @return self
     */
    public function href(string $href): self
    {
        return $this->with('href', $href);
    }

    /**
     * The builder with the settings set.
     *
     * @param  array<mixed>  $settings
     * @return self
     */
    public function settings(array $settings): self
    {
        return $this->with('settings', $settings);
    }

    /**
     * The builder with the choices set.
     *
     * @param  Option<ChatAgentChoicesData>|ChatAgentChoicesData  $choices
     * @return self
     */
    public function choices(mixed $choices): self
    {
        return $this->with('choices', $choices);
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
     * The builder with the settings note set.
     *
     * @param  Option<string>|string  $settingsNote
     * @return self
     */
    public function settingsNote(mixed $settingsNote): self
    {
        return $this->with('settingsNote', $settingsNote);
    }

    /**
     * The builder with the context set.
     *
     * @param  Option<UsageData>|UsageData  $context
     * @return self
     */
    public function context(mixed $context): self
    {
        return $this->with('context', $context);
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
     * The ChatAgentData of the values set; refused while a required value is missing.
     *
     * @return ChatAgentData
     *
     * @throws BuildIncomplete
     */
    public function build(): ChatAgentData
    {
        return $this->built(ChatAgentData::class, self::REQUIRED);
    }
}
