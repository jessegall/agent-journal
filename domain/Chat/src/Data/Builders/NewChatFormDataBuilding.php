<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\NewChatFormData;

/**
 * Builds a NewChatFormData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class NewChatFormDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'title',
        'nameLabel',
        'namePlaceholder',
        'profileLabel',
        'noProfileLabel',
        'profiles',
        'defaultProfile',
        'projectLabel',
        'noProjectLabel',
        'noProjectLine',
        'projects',
        'defaultProject',
        'folderLabel',
        'folderOptions',
        'busyFolderNote',
        'copyUnavailableNote',
        'agentLabel',
        'accounts',
        'modelLabel',
        'effortLabel',
        'noAccountText',
        'addAccountLabel',
        'addAccountLine',
        'addAccountHref',
        'startLabel',
        'localStarts',
        'startedChatHref',
        'startCommandLine',
        'url',
        'chatNames',
        'otherWaysLabel',
    ];

    /**
     * The builder with the title set.
     *
     * @param  string  $title
     * @return self
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the name label set.
     *
     * @param  string  $nameLabel
     * @return self
     */
    public function nameLabel(string $nameLabel): self
    {
        return $this->with('nameLabel', $nameLabel);
    }

    /**
     * The builder with the name placeholder set.
     *
     * @param  string  $namePlaceholder
     * @return self
     */
    public function namePlaceholder(string $namePlaceholder): self
    {
        return $this->with('namePlaceholder', $namePlaceholder);
    }

    /**
     * The builder with the profile label set.
     *
     * @param  string  $profileLabel
     * @return self
     */
    public function profileLabel(string $profileLabel): self
    {
        return $this->with('profileLabel', $profileLabel);
    }

    /**
     * The builder with the no profile label set.
     *
     * @param  string  $noProfileLabel
     * @return self
     */
    public function noProfileLabel(string $noProfileLabel): self
    {
        return $this->with('noProfileLabel', $noProfileLabel);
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
     * The builder with the default profile set.
     *
     * @param  Option<string>  $defaultProfile
     * @return self
     */
    public function defaultProfile(Option $defaultProfile = new None()): self
    {
        return $this->with('defaultProfile', $defaultProfile);
    }

    /**
     * The builder with the project label set.
     *
     * @param  string  $projectLabel
     * @return self
     */
    public function projectLabel(string $projectLabel): self
    {
        return $this->with('projectLabel', $projectLabel);
    }

    /**
     * The builder with the no project label set.
     *
     * @param  string  $noProjectLabel
     * @return self
     */
    public function noProjectLabel(string $noProjectLabel): self
    {
        return $this->with('noProjectLabel', $noProjectLabel);
    }

    /**
     * The builder with the no project line set.
     *
     * @param  string  $noProjectLine
     * @return self
     */
    public function noProjectLine(string $noProjectLine): self
    {
        return $this->with('noProjectLine', $noProjectLine);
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
     * The builder with the default project set.
     *
     * @param  Option<string>  $defaultProject
     * @return self
     */
    public function defaultProject(Option $defaultProject = new None()): self
    {
        return $this->with('defaultProject', $defaultProject);
    }

    /**
     * The builder with the folder label set.
     *
     * @param  string  $folderLabel
     * @return self
     */
    public function folderLabel(string $folderLabel): self
    {
        return $this->with('folderLabel', $folderLabel);
    }

    /**
     * The builder with the folder options set.
     *
     * @param  array<mixed>  $folderOptions
     * @return self
     */
    public function folderOptions(array $folderOptions): self
    {
        return $this->with('folderOptions', $folderOptions);
    }

    /**
     * The builder with the busy folder note set.
     *
     * @param  string  $busyFolderNote
     * @return self
     */
    public function busyFolderNote(string $busyFolderNote): self
    {
        return $this->with('busyFolderNote', $busyFolderNote);
    }

    /**
     * The builder with the copy unavailable note set.
     *
     * @param  string  $copyUnavailableNote
     * @return self
     */
    public function copyUnavailableNote(string $copyUnavailableNote): self
    {
        return $this->with('copyUnavailableNote', $copyUnavailableNote);
    }

    /**
     * The builder with the agent label set.
     *
     * @param  string  $agentLabel
     * @return self
     */
    public function agentLabel(string $agentLabel): self
    {
        return $this->with('agentLabel', $agentLabel);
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
     * The builder with the model label set.
     *
     * @param  string  $modelLabel
     * @return self
     */
    public function modelLabel(string $modelLabel): self
    {
        return $this->with('modelLabel', $modelLabel);
    }

    /**
     * The builder with the effort label set.
     *
     * @param  string  $effortLabel
     * @return self
     */
    public function effortLabel(string $effortLabel): self
    {
        return $this->with('effortLabel', $effortLabel);
    }

    /**
     * The builder with the no account text set.
     *
     * @param  string  $noAccountText
     * @return self
     */
    public function noAccountText(string $noAccountText): self
    {
        return $this->with('noAccountText', $noAccountText);
    }

    /**
     * The builder with the add account label set.
     *
     * @param  string  $addAccountLabel
     * @return self
     */
    public function addAccountLabel(string $addAccountLabel): self
    {
        return $this->with('addAccountLabel', $addAccountLabel);
    }

    /**
     * The builder with the add account line set.
     *
     * @param  string  $addAccountLine
     * @return self
     */
    public function addAccountLine(string $addAccountLine): self
    {
        return $this->with('addAccountLine', $addAccountLine);
    }

    /**
     * The builder with the add account href set.
     *
     * @param  string  $addAccountHref
     * @return self
     */
    public function addAccountHref(string $addAccountHref): self
    {
        return $this->with('addAccountHref', $addAccountHref);
    }

    /**
     * The builder with the start label set.
     *
     * @param  string  $startLabel
     * @return self
     */
    public function startLabel(string $startLabel): self
    {
        return $this->with('startLabel', $startLabel);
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
     * The builder with the started chat href set.
     *
     * @param  Option<string>  $startedChatHref
     * @return self
     */
    public function startedChatHref(Option $startedChatHref = new None()): self
    {
        return $this->with('startedChatHref', $startedChatHref);
    }

    /**
     * The builder with the start command line set.
     *
     * @param  string  $startCommandLine
     * @return self
     */
    public function startCommandLine(string $startCommandLine): self
    {
        return $this->with('startCommandLine', $startCommandLine);
    }

    /**
     * The builder with the url set.
     *
     * @param  string  $url
     * @return self
     */
    public function url(string $url): self
    {
        return $this->with('url', $url);
    }

    /**
     * The builder with the chat names set.
     *
     * @param  array<mixed>  $chatNames
     * @return self
     */
    public function chatNames(array $chatNames): self
    {
        return $this->with('chatNames', $chatNames);
    }

    /**
     * The builder with the other ways label set.
     *
     * @param  string  $otherWaysLabel
     * @return self
     */
    public function otherWaysLabel(string $otherWaysLabel): self
    {
        return $this->with('otherWaysLabel', $otherWaysLabel);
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
