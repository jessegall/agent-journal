<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordNamedByNumber;
use App\Mcp\JournalTool;
use Domain\Automation\Data\ActionAnswerData;
use Domain\Automation\Data\CheckOutcomeData;
use Domain\Automation\Data\CheckStateData;
use Domain\Automation\Data\LatestRunData;
use Domain\Automation\Data\NextTimesData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Mcp\AutomationToolAccess;
use Domain\Automation\Mcp\AutomationToolSchema;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ActionRegistry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Reads the definition and latest result of an automation in the verified home.
 */
#[Name('automations_read')]
#[Description('automation.mcp.tools.read.description')]
final class ReadAutomationTool extends JournalTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'automation' => AutomationToolSchema::target($schema),
            'chat' => AutomationToolSchema::chat($schema),
        ];
    }

    /**
     * The definition, available actions and latest outcome.
     */
    public function handle(
        Request $request,
        RecordTypeRegistry $records,
        AutomationToolAccess $access,
        ActorNameReader $names,
        ActionRegistry $actions,
    ): Response {
        try {
            $home = $access->readableHome(Option::fromValue($request->string('chat')->toString()));
            $id = $records->idOf(Automation::class, $request->string('automation')->toString());
            $automation = $access->automationIn($home, $id);
        } catch (RecordNamedByNumber|ModelNotFoundException) {
            return Response::error(__('core.policy.unavailable'));
        } catch (AutomationRefused $refusal) {
            return Response::error($refusal->getMessage());
        }

        $reach = $automation->reach($actions);

        if (! $access->mayReadReach($reach)) {
            return Response::json([
                'id' => $automation->id,
                'number' => $automation->number,
                'version' => $automation->version,
                'status' => $automation->status->value,
            ]);
        }

        $latest = $automation->runs()->latest('id')->option()
            ->filter($access->mayReadRun(...))
            ->map(self::outcomeOf(?, $access));

        $upcoming = $automation->trigger->time()->map(NextTimesData::ofTrigger(...))
            ->map(static fn (NextTimesData $times): array => $times->times)
            ->getOrElse([]);

        return Response::json([
            'id' => $automation->id,
            'number' => $automation->number,
            'title' => $automation->title,
            'version' => $automation->version,
            'status' => $automation->status->value,
            'place' => $automation->place,
            'maker' => [
                'id' => $automation->actor_id,
                'name' => $names->nameOf($automation->actor_id),
            ],
            'trigger' => $automation->trigger,
            'limit' => $automation->limit->value,
            'action' => self::actionOf($automation, $access),
            'integrations' => $access->integrationsOf($automation),
            'nextAt' => $automation->next_at->getOrElse(null),
            'upcomingTriggerTimes' => $upcoming,
            'lastRun' => $latest->getOrElse(null),
            'lastCheck' => $automation->check_state->map(self::checkOf(...))->getOrElse(null),
            'isCheckRunning' => $automation->check_attempt->isDefined(),
            'availableActions' => $access->actionsInHome(),
        ]);
    }

    /**
     * The current action, with inputs when the action stays in the chat.
     *
     * @param  Automation  $automation
     * @param  AutomationToolAccess  $access
     * @return ActionAnswerData
     */
    private static function actionOf(Automation $automation, AutomationToolAccess $access): ActionAnswerData
    {
        $key = $automation->action->key;

        if ($access->actsInHome($key)) {
            return ActionAnswerData::from([
                'key' => $key,
                'input' => $automation->action->input,
            ]);
        }

        return ActionAnswerData::from(['key' => $key]);
    }

    /**
     * How the command of a check ended last, with what it printed.
     *
     * @param  CheckStateData  $state
     * @return CheckOutcomeData
     */
    private static function checkOf(CheckStateData $state): CheckOutcomeData
    {
        $result = $state->result;

        return CheckOutcomeData::from([
            'at' => $state->at,
            'status' => $result->status->value,
            'exitCode' => $result->exitCode,
            'reason' => $result->reason,
            'output' => $result->output,
        ]);
    }

    /**
     * @param  AutomationRun  $run
     * @param  AutomationToolAccess  $access
     * @return LatestRunData
     */
    private static function outcomeOf(AutomationRun $run, AutomationToolAccess $access): LatestRunData
    {
        $receipt = $run->action_key->filter($access->actsInHome(...))->flatMap(static fn (): Option => $run->receipt);

        return LatestRunData::from([
            'id' => $run->id,
            'cause' => $run->cause->value,
            'status' => $run->status->value,
            'scheduledAt' => $run->scheduled_at->toIso8601String(),
            'reason' => $run->reason,
            'receipt' => $receipt,
        ]);
    }
}
