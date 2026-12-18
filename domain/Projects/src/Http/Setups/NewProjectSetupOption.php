<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use App\Http\Data\ProjectChoiceData;
use App\Http\Support\RoutedSetupOption;
use Override;

/**
 * The way to start a new project whose files the journal keeps, with its own Git repository.
 */
final readonly class NewProjectSetupOption extends RoutedSetupOption
{
    public function __construct()
    {
        parent::__construct(Icon::Add);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOffered(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectListChoice(): Option
    {
        $label = __('projects.setups.new_option.new_chat_label');
        $line = __('projects.setups.new_option.option.line');
        $href = route($this->dialogRoute());
        $option = CreationOptionData::linkTo('new-project', $label, $line, $href, Icon::Add);

        return Some::create(ProjectChoiceData::withWorkspaces($option, true, true));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choice(): string
    {
        return 'new';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setupRoute(): string
    {
        return 'setup.connect.new';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogRoute(): string
    {
        return 'projects.add.new';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('projects.setups.new_option.option.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('projects.setups.new_option.option.line');
    }
}
