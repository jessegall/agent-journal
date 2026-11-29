<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\ProposeRuleDeclaration;

use App\Bus\Contracts\CommandHandler;
use App\CommandRules\Commands\ProposeCommandRule\ProposeCommandRuleCommand;
use App\CommandRules\Declarations\RuleDeclarations;
use App\CommandRules\Exceptions\DeclarationInvalid;
use App\CommandRules\Values\ProposalReceipt;
use Generator;

final readonly class ProposeRuleDeclarationHandler implements CommandHandler
{
    public function __construct(private RuleDeclarations $declarations) {}

    /**
     * @throws DeclarationInvalid
     *
     * @return Generator<int, ProposeCommandRuleCommand, ProposalReceipt, ProposalReceipt>
     */
    public function handle(ProposeRuleDeclarationCommand $command): Generator
    {
        $declared = $this->declarations->readSentFile($command->declarationFile);

        return yield new ProposeCommandRuleCommand(
            $command->commandRequestId,
            $declared->requestId,
            $declared->proposed,
        );
    }
}
