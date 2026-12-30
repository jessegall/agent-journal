<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Data\NewChatElsewhereData;
use Domain\Chat\Data\NewChatFormData;
use Domain\Chat\Data\NewChatStartData;

/**
 * Builds a NewChatFormData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class NewChatFormDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['start', 'accountDialog', 'sendHref', 'elsewhere'];

    /**
     * The builder with the name set.
     *
     * @param  Option<string>|string  $name
     * @return self
     */
    public function name(mixed $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The builder with the accounts set.
     *
     * @param  array<mixed>  $accounts
     * @return self
     */
    public function accounts(array $accounts): self
    {
        return $this->with('accounts', $accounts);
    }

    /**
     * The builder with the choices set.
     *
     * @param  array<mixed>  $choices
     * @return self
     */
    public function choices(array $choices): self
    {
        return $this->with('choices', $choices);
    }

    /**
     * The builder with the start set.
     *
     * @param  NewChatStartData  $start
     * @return self
     */
    public function start(NewChatStartData $start): self
    {
        return $this->with('start', $start);
    }

    /**
     * The builder with the entries set.
     *
     * @param  array<mixed>  $entries
     * @return self
     */
    public function entries(array $entries): self
    {
        return $this->with('entries', $entries);
    }

    /**
     * The builder with the account dialog set.
     *
     * @param  DialogReferenceData  $accountDialog
     * @return self
     */
    public function accountDialog(DialogReferenceData $accountDialog): self
    {
        return $this->with('accountDialog', $accountDialog);
    }

    /**
     * The builder with the send href set.
     *
     * @param  string  $sendHref
     * @return self
     */
    public function sendHref(string $sendHref): self
    {
        return $this->with('sendHref', $sendHref);
    }

    /**
     * The builder with the elsewhere set.
     *
     * @param  NewChatElsewhereData  $elsewhere
     * @return self
     */
    public function elsewhere(NewChatElsewhereData $elsewhere): self
    {
        return $this->with('elsewhere', $elsewhere);
    }

    /**
     * The builder with the asks where set.
     *
     * @param  bool  $asksWhere
     * @return self
     */
    public function asksWhere(bool $asksWhere): self
    {
        return $this->with('asksWhere', $asksWhere);
    }

    /**
     * The builder with the terminals set.
     *
     * @param  array<mixed>  $terminals
     * @return self
     */
    public function terminals(array $terminals): self
    {
        return $this->with('terminals', $terminals);
    }

    /**
     * The builder with the offers link set.
     *
     * @param  bool  $offersLink
     * @return self
     */
    public function offersLink(bool $offersLink): self
    {
        return $this->with('offersLink', $offersLink);
    }

    /**
     * The NewChatFormData of the values set; refused while a required value is missing.
     *
     * @return NewChatFormData
     *
     * @throws BuildIncomplete
     */
    public function build(): NewChatFormData
    {
        return $this->built(NewChatFormData::class, self::REQUIRED);
    }
}
