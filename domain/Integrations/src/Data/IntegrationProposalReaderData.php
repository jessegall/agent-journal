<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Integrations\Models\IntegrationProposal;
use Illuminate\Container\Container;

/**
 * A proposed integration as the page shows it: which agent proposed it and how far it is. Its page adds what it offers.
 */
final class IntegrationProposalReaderData extends RecordReaderData
{
    /**
     * The proposal with its agent.
     */
    public static function fromIntegrationProposal(IntegrationProposal $integrationProposal): RecordReaderData
    {
        $status = $integrationProposal->currentStatus();
        $names = Container::getInstance()->make(ActorNameReader::class);

        return self::titled($integrationProposal->name)
            ->withIcon(Icon::Connections, $status->iconStatus())
            ->withField(__('integrations.account.state'), $status->label())
            ->withField(
                __('integrations.proposal.proposed_by'),
                $names->nameOrGone($integrationProposal->actor_id),
            );
    }
}
