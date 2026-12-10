<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Agents\Http\Layouts\AgentsPageLayout;
use Domain\Agents\Http\Requests\AgentRequest;
use Domain\Agents\Http\Resolvers\AgentReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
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

    #[DataResolver(AgentReaderResolver::class)]
    public RecordReaderData $reader;
}
