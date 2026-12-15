<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Publishing\Models\AgentPublication;
use App\Enums\Icon;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Support\AgentFilesDialog;
use Domain\Core\Agents\Models\Agent;
use PhpOption\Option;

/**
 * An agent as the reader beside its list shows it, built from the model.
 */
final class AgentReaderData extends RecordReaderData
{
    /**
     * The agent with a line on how to give it work, the model and the effort it runs on, and the version of its
     * instructions and skills.
     */
    public static function fromAgent(Agent $agent): RecordReaderData
    {
        $publication = $agent->findPublication();
        $inUse = $publication->flatMap(self::numberInUseOf(...))->map(self::versionLabelOf(...));
        $waiting = $publication->flatMap(self::waitingNumberOf(...))->map(self::versionLabelOf(...));
        $failure = $publication->flatMap(self::deliveryFailureOf(...))->map(self::failureLabel(...));

        $reader = self::titled($agent->name)
            ->withIcon(Icon::Agents)
            ->withMeta(__('agents.from_agent.with_meta', ['number' => $agent->number]))
            ->withBody(__('agents.reader.body', ['name' => $agent->name]))
            ->withField(__('agents.reader_model'), $agent->model->key())
            ->withField(__('agents.reader_effort'), $agent->effort->key())
            ->withFieldWhenSet(__('agents.reader.files_in_use'), $inUse)
            ->withFieldWhenSet(__('agents.reader.files_waiting'), $waiting)
            ->withFieldWhenSet(__('agents.reader.delivery'), $failure);

        foreach (ScratchVolume::query()->ofActorId($agent->actor_id)->option() as $scratch) {
            return $reader->withSection(__('agents.reader.files'), [self::scratchFolderLineOf($scratch)]);
        }

        return $reader;
    }

    /**
     * The agent's own folder, with the Delete that first shows what is in it.
     */
    private static function scratchFolderLineOf(ScratchVolume $scratch): ReaderLineData
    {
        $name = __('agents.reader.own_folder');

        $action = AgentFilesDialog::openActionOf($scratch->id);

        return ReaderLineData::withAction($name, __('agents.reader.own_folder_note'), $action);
    }

    /**
     * The number of the version the agent has in use.
     *
     * @param  AgentPublication  $publication
     * @return Option<int>
     */
    private static function numberInUseOf(AgentPublication $publication): Option
    {
        return $publication->numberInUse();
    }

    /**
     * The number of a newer version that waits to be published.
     *
     * @param  AgentPublication  $publication
     * @return Option<int>
     */
    private static function waitingNumberOf(AgentPublication $publication): Option
    {
        return $publication->waitingNumber();
    }

    /**
     * Why the last delivery failed.
     *
     * @param  AgentPublication  $publication
     * @return Option<string>
     */
    private static function deliveryFailureOf(AgentPublication $publication): Option
    {
        return $publication->delivery_failure;
    }

    /**
     * Version and its number.
     */
    private static function versionLabelOf(int $number): string
    {
        return __('agents.reader.version', ['number' => $number]);
    }

    /**
     * The notice of a failed delivery, without the reason the disk gave.
     */
    private static function failureLabel(): string
    {
        return __('agents.reader.delivery_failed');
    }
}
