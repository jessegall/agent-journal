<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Options\Option;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Data\ConfirmData;
use App\Mcp\Dto\KeptCall;
use App\Mcp\JournalTool;
use App\Mcp\KeptCallCache;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Goes on with a call a tool asked about. The server runs that call in its place, as any call, so what the agent may do is
 * decided again. It is always there, as an agent asked a question must be able to answer it.
 */
#[AlwaysAvailable]
#[Name('journal_confirm')]
#[UseWords('core.mcp.tools.confirm.done')]
#[Description('core.mcp.tools.confirm.description')]
final class ConfirmTool extends JournalTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description(__('core.mcp.tools.confirm.id.description'))->required(),
            'answer' => $schema->string()
                ->min(ConfirmData::ANSWER_MINIMUM)
                ->max(ConfirmData::ANSWER_LIMIT)
                ->description(__('core.mcp.tools.confirm.answer.description'))
                ->required(),
        ];
    }

    /**
     * The kept call the data goes on with; none when the agent has none with that id.
     *
     * @param  ConfirmData  $data
     * @param  KeptCallCache  $calls
     * @return Option<KeptCall>
     */
    public function callFor(ConfirmData $data, KeptCallCache $calls): Option
    {
        return $calls->take($data->id);
    }
}
