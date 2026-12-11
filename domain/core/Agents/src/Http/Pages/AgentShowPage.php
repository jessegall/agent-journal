<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class AgentShowPage extends AgentsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(AgentRequest::class)]
    public AgentRequest $request;

    #[RecordReader(AgentRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
