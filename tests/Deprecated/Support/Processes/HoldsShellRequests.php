<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Processes;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Declarations\Data\RuleDeclaration;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A command request the journal holds for an agent's line it does not know, acme verify, and the declaration file
 * that proposes a rule for it.
 */
trait HoldsShellRequests
{
    /**
     * The id of the request held when the start's line acme verify is an unknown command.
     */
    private function heldRequest(TestJournal $journal, TestStart $start): string
    {
        return $journal->actAsAgentIds($start->agent->id, $start->session->id)->runUnkeyed(new OpenShellRequestCommand(
            operation: 'acme verify',
            bindingDigest: hash('sha256', 'acme verify'),
            line: 'acme verify',
            workingFolder: base_path(),
            reason: RequestPauseReason::UnknownCommand,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;
    }

    private function declarationFile(string $requestKey): string
    {
        $proposed = AcmeDeclaration::proposedVerify();
        $declaration = RuleDeclaration::from([
            'request_id' => $requestKey,
            'evidence' => $proposed->evidence,
            'examples' => array_map(fn (RuleExample $example) => $example->toArray(), $proposed->examples),
            'rule' => $proposed->rule->toArray(),
        ]);

        return json_encode(['declarations' => [$declaration->toArray()]], JSON_THROW_ON_ERROR);
    }
}
