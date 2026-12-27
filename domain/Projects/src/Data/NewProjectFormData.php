<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The texts of the step that starts a new project with its own Git repository, or cloned from a remote on a branch.
 */
#[TypeScript]
final class NewProjectFormData extends JournalData
{
    #[Computed]
    public string $nameLabel {
        get => __('projects.pages.setups.new.name_label');
    }

    #[Computed]
    public string $nameHint {
        get => __('projects.pages.setups.new.name_hint');
    }

    #[Computed]
    public string $remoteLabel {
        get => __('projects.pages.setups.new.remote_label');
    }

    #[Computed]
    public string $remoteHint {
        get => __('projects.pages.setups.new.remote_hint');
    }

    #[Computed]
    public string $choiceLabel {
        get => __('projects.pages.setups.new.choice_label');
    }

    #[Computed]
    public string $choiceSearchLabel {
        get => __('projects.pages.setups.new.choice_search_label');
    }

    #[Computed]
    public string $branchLabel {
        get => __('projects.pages.setups.new.branch_label');
    }

    #[Computed]
    public string $branchSearchLabel {
        get => __('projects.pages.setups.new.branch_search_label');
    }

    #[Computed]
    public string $readingBranchesLabel {
        get => __('projects.pages.setups.new.reading_branches_label');
    }

    #[Computed]
    public string $creatingLabel {
        get => __('projects.pages.setups.new.creating_label');
    }

    /**
     * The step's heading.
     */
    public static function title(): string
    {
        return __('projects.pages.setups.new.title');
    }

    /**
     * The line under the step's heading.
     */
    public static function line(): string
    {
        return __('projects.pages.setups.new.line');
    }

    /**
     * The button that creates the project.
     */
    public static function primary(): SetupActionData
    {
        return SetupActionData::from(['label' => __('projects.pages.setups.new.create_label')]);
    }
}
