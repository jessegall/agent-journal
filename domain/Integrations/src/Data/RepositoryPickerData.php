<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Number;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that chooses the repository to clone, in the setup and in the add project dialog: the texts of its search and
 * its list.
 */
#[TypeScript]
final class RepositoryPickerData extends JournalData
{
    #[Computed]
    public string $searchLabel {
        get => __('integrations.pages.setups.github_repositories.search_label');
    }

    #[Computed]
    public string $loadingText {
        get => __('integrations.pages.setups.github_repositories.loading_text');
    }

    #[Computed]
    public string $noMatchText {
        get => __('integrations.pages.setups.github_repositories.no_match_text');
    }

    #[Computed]
    public string $tryAgainLabel {
        get => __('core.frontend.words.try_again');
    }

    /**
     * The step's title.
     */
    public static function title(): string
    {
        return __('integrations.pages.setups.github_repositories.title');
    }

    /**
     * What stands under a list that does not hold every repository of the account.
     */
    public static function cutOffNote(): string
    {
        return __('integrations.pages.setups.github_repositories.cut_off_note', [
            'count' => Number::format(RepositoryListReader::COUNT_LIMIT),
        ]);
    }

    /**
     * The line under the step's title: the account's name, when it has one, and who it is signed in as.
     */
    public static function lineOf(IntegrationAccount $account): string
    {
        $line = __('integrations.pages.setups.github_repositories.line', ['login' => $account->connectedLogin()]);

        return $account->name->map(static fn (string $name): string => "{$name} · {$line}")->getOrElse($line);
    }
}
