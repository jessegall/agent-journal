<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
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
    private const array REQUIRED = ['start', 'connectingHref', 'accountDialog', 'sendHref'];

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
     * The builder with the projects set.
     *
     * @param  array<mixed>  $projects
     * @return self
     */
    public function projects(array $projects): self
    {
        return $this->with('projects', $projects);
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
     * The builder with the profiles set.
     *
     * @param  array<mixed>  $profiles
     * @return self
     */
    public function profiles(array $profiles): self
    {
        return $this->with('profiles', $profiles);
    }

    /**
     * The builder with the images set.
     *
     * @param  array<mixed>  $images
     * @return self
     */
    public function images(array $images): self
    {
        return $this->with('images', $images);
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
     * The builder with the local starts set.
     *
     * @param  array<mixed>  $localStarts
     * @return self
     */
    public function localStarts(array $localStarts): self
    {
        return $this->with('localStarts', $localStarts);
    }

    /**
     * The builder with the is connecting set.
     *
     * @param  bool  $isConnecting
     * @return self
     */
    public function isConnecting(bool $isConnecting): self
    {
        return $this->with('isConnecting', $isConnecting);
    }

    /**
     * The builder with the connecting href set.
     *
     * @param  string  $connectingHref
     * @return self
     */
    public function connectingHref(string $connectingHref): self
    {
        return $this->with('connectingHref', $connectingHref);
    }

    /**
     * The builder with the started chat href set.
     *
     * @param  Option<string>|string  $startedChatHref
     * @return self
     */
    public function startedChatHref(mixed $startedChatHref): self
    {
        return $this->with('startedChatHref', $startedChatHref);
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
