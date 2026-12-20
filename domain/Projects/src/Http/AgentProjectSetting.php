<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\AgentMenuSetting;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Projects\Commands\ChooseProjectCheckout\ChooseProjectCheckoutCommand;
use Domain\Projects\Http\Dialogs\AgentProjectsDialog;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * The project of a chat's agent in its pop-up: the ones it holds to choose from, and the way to add or remove one.
 */
#[Dialog(AgentProjectsDialog::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AgentProjectSetting implements AgentMenuSetting
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingOf(AgentContract $agent): Option
    {
        if (! $agent->driver::worksInAgentContainer()) {
            return None::create();
        }

        $choices = [];

        foreach (ProjectCheckout::query()->activeOf($agent->actorId)->get() as $checkout) {
            $choices[] = self::choiceOf($checkout, $choices === []);
        }

        $choices[] = self::changeChoiceOf($agent, $choices === []);

        $setting = ReaderSettingData::from([
            'title' => __('projects.agent_setting.title'),
            'choices' => $choices,
        ]);

        return new Some($setting);
    }

    /**
     * The choice of a project folder the agent holds.
     */
    private static function choiceOf(ProjectCheckout $checkout, bool $isCurrent): ReaderChoiceData
    {
        $label = $checkout->project->name;

        $action = PageActionData::ofCommand($label, ChooseProjectCheckoutCommand::class, $checkout->project_id, [
            'checkout' => $checkout->id,
        ]);

        return ReaderChoiceData::ofAction($action, $isCurrent);
    }

    /**
     * The choice that opens the agent's projects; without any it says the agent has none.
     */
    private static function changeChoiceOf(AgentContract $agent, bool $isOnly): ReaderChoiceData
    {
        $labelKey = $isOnly ? 'projects.agent_setting.none' : 'projects.agent_setting.change';
        $label = __($labelKey);
        $dialog = DialogReferenceData::forRecord(AgentProjectsDialog::class, $agent->id);
        $action = PageActionData::dialog($label, $dialog);

        return ReaderChoiceData::ofAction($action, $isOnly);
    }
}
