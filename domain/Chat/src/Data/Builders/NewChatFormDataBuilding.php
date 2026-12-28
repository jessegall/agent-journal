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
use Domain\Chat\Data\NewChatStartSectionData;

/**
 * Builds a NewChatFormData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class NewChatFormDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['start', 'accountDialog', 'sendHref'];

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
     * The builder with the repositories set.
     *
     * @param  array<mixed>  $repositories
     * @return self
     */
    public function repositories(array $repositories): self
    {
        return $this->with('repositories', $repositories);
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
     * The builder with the start section set.
     *
     * @param  Option<NewChatStartSectionData>|NewChatStartSectionData  $startSection
     * @return self
     */
    public function startSection(mixed $startSection): self
    {
        return $this->with('startSection', $startSection);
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
     * The builder with the machines set.
     *
     * @param  array<mixed>  $machines
     * @return self
     */
    public function machines(array $machines): self
    {
        return $this->with('machines', $machines);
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
