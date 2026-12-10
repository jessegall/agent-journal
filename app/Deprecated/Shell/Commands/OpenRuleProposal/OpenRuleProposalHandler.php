<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\OpenRuleProposal;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Resolvers\Shell\RequestedProposalResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Commands\AddRuleProposalRevision\AddRuleProposalRevisionCommand;
use App\Deprecated\Shell\Commands\AnswerShellRequest\AnswerShellRequestCommand;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use App\Deprecated\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;

/**
 * The proposal of the author's request id: the one it opened before when it proposed the same payload, otherwise a
 * new one with its first revision.
 *
 * @deprecated
 */
#[Atomic]
final readonly class OpenRuleProposalHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProjectResolver<Project>  $project
     * @param  ShellRequestResolver<Option<ShellRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectResolver $project,

        #[Optional, Lock]
        private ShellRequestResolver $request,

    ) {}

    /**
     * @return Generator<int, AddRuleProposalRevisionCommand|AnswerShellRequestCommand, mixed, RuleProposal>
     *
     * @throws RuleProposalRefused when the request id already proposed another payload
     */
    public function handle(OpenRuleProposalCommand $command): Generator
    {
        $project = $this->project->byId($command->projectId)->resolve();

        $existing = $this->existingProposal($command, $project);
        $proposal = $existing->getOrCall(fn (): RuleProposal => $this->newProposal($command, $project));

        if ($proposal->current_revision === 0) {
            yield new AddRuleProposalRevisionCommand($proposal->id, $command->author, $command->proposed);

            $proposal->refresh();
        }

        $replied = $this->repliedRequest($command);

        if ($this->isReplyWithoutProposal($existing, $replied)) {
            yield new AnswerShellRequestCommand($replied->get()->id, $proposal->id);
        }

        return $proposal;
    }

    /**
     * The proposal the request id opened before, which must carry the same payload.
     *
     * @return Option<RuleProposal>
     *
     * @throws RuleProposalRefused
     */
    private function existingProposal(OpenRuleProposalCommand $command, Project $project): Option
    {
        $existing = RequestedProposalResolver::of($project, $command->author, $command->requestId)->resolve();

        if ($existing->isDefined()) {
            $existing->get()->assertSameRequest($command->proposed);
        }

        return $existing;
    }

    /**
     * The shell request the proposal answers, none when it answers none.
     *
     * @return Option<ShellRequest>
     */
    private function repliedRequest(OpenRuleProposalCommand $command): Option
    {
        $requestId = $command->repliedShellRequestId();

        if ($requestId->isEmpty()) {
            return None::create();
        }

        return $this->request->byId($requestId->get())->resolve();
    }

    private function newProposal(OpenRuleProposalCommand $command, Project $project): RuleProposal
    {
        $replied = $this->repliedRequest($command)->getOrElse(null);

        return $project->createRuleProposal($command->author, $command->requestId, $command->proposed, $replied);
    }

    /** @param  \PhpOption\Option<*>  $existing */
    /**
     * @param  Option<covariant object>  $existing
     * @param  Option<covariant object>  $replied
     */
    private function isReplyWithoutProposal(Option $existing, Option $replied): bool
    {
        return ! $existing->isDefined() && $replied->isDefined();
    }
}
