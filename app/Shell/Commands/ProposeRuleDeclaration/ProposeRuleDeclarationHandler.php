<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeRuleDeclaration;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Commands\ProposeCommandRule\ProposeCommandRuleCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Declarations\RuleDeclarations;
use App\Shell\Exceptions\DeclarationInvalid;
use Generator;

final readonly class ProposeRuleDeclarationHandler implements CommandHandler
{
    public function __construct(private RuleDeclarations $declarations) {}

    /**
     * @return Generator<int, ProposeCommandRuleCommand, ProposalReceipt, ProposalReceipt>
     *
     * @throws DeclarationInvalid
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
