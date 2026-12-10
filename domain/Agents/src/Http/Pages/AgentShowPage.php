<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Agents\Http\Layouts\AgentsPageLayout;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One agent beside the list. Opening it changes nothing.
 */
final class AgentShowPage extends AgentsPageLayout
{
    private const string DRIVER_LABEL = 'Driver';

    private const string MODEL_LABEL = 'Model';

    private const string ACTOR_LABEL = 'Actor';

    protected function selectedKey(Request $request): string|null
    {
        return $this->agentId($request);
    }

    protected function reader(Request $request): Option
    {
        $agent = $this->agents->findOrFail($this->agentId($request));
        $reader = RecordReaderData::from([
            'title' => "Agent {$agent->number}",
            'subtitle' => $agent->name,
            'fields' => [
                ReaderFieldData::from(['label' => self::DRIVER_LABEL, 'value' => $agent->driver]),
                ReaderFieldData::from(['label' => self::MODEL_LABEL, 'value' => $agent->model]),
                ReaderFieldData::from(['label' => self::ACTOR_LABEL, 'value' => $agent->actor_id]),
            ],
            'body' => Optional::create(),
            'sections' => [],
        ]);

        return Some::create($reader);
    }

    /**
     * The id of the agent the route names.
     */
    private function agentId(Request $request): string
    {
        return (string) $request->route('agent');
    }
}
