<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\IntegrationProposalDecisionData;
use Domain\Integrations\Events\IntegrationProposalEvent;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationProposalRequest;
use Domain\Integrations\Http\Resolvers\IntegrationProposalResolver;
use Domain\Integrations\Models\IntegrationProposal;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One proposed integration beside the list of integrations, where the user it waits for reviews or denies it.
 */
#[TypeScript]
#[PageRequest(IntegrationProposalRequest::class)]
#[Policy(IntegrationProposal::class, Authorize::Read)]
#[Route('/integrations/proposals/{proposal}', 'integrations.proposals.show')]
final class IntegrationProposalPage extends IntegrationsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(IntegrationProposalRequest::class)]
    public IntegrationProposalRequest $request;

    #[RecordReader(IntegrationProposalRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * What is proposed and the buttons that decide it, read again after each event of a proposal.
     */
    #[DataResolver(IntegrationProposalResolver::class, reloadSignals: [IntegrationProposalEvent::class])]
    public LiveProp|IntegrationProposalDecisionData $decision;

    /**
     * The proposal's own reader, with its service and its buttons below its title.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/ProposalReader');
    }
}
