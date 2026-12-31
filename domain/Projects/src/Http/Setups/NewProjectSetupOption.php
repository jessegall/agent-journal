<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Setups;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Contracts\SetupOption;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Override;

/**
 * The way to start a new project whose files the journal keeps, with its own Git repository.
 */
#[Dialog(NewProjectDialog::class)]
final readonly class NewProjectSetupOption extends SetupOption
{
    public function __construct()
    {
        parent::__construct(Icon::Project);
    }

    /**
     * The card in the setup, which makes the project at a press.
     *
     * @return Option<SetupOptionData>
     */
    #[Override]
    public function option(): Option
    {
        $title = $this->title();
        $line = $this->line();

        return new Some(SetupOptionData::forChoice($this->choice(), Icon::Project, $title, $line));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function projectListLabel(): Option
    {
        return new Some(__('projects.setups.new_option.new_chat_label'));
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
    protected function setupRoute(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialog(): DialogReferenceData
    {
        return DialogReferenceData::to(NewProjectDialog::class);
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createHref(): Option
    {
        return new Some(route('projects.new.store', absolute: false));
    }
}
