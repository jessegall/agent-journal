<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeRuleDeclaration;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Declarations\RuleDeclarationReader;
use App\Shell\Exceptions\DeclarationInvalid;
use Generator;

/**
 * @deprecated
 */
final readonly class ProposeRuleDeclarationHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(private RuleDeclarationReader $declarations) {}

    /**
     * @return Generator<int, ProposeShellRuleCommand, ProposalReceipt, ProposalReceipt>
     *
     * @throws DeclarationInvalid
     */
    public function handle(ProposeRuleDeclarationCommand $command): Generator
    {
        $declared = $this->declarations->readSentFile($command->declarationFile);

        return yield from $this->childResult(new ProposeShellRuleCommand(
            $command->shellRequestId,
            $declared->requestId,
            $declared->proposed,
        ));
    }
}
