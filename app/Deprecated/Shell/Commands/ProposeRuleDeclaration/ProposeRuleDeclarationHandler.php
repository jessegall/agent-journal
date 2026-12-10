<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProposeRuleDeclaration;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Declarations\RuleDeclarationReader;
use App\Deprecated\Shell\Exceptions\DeclarationInvalid;
use Generator;
use App\Deprecated\Shell\Commands\ProposeRuleDeclaration\ProposeRuleDeclarationCommand;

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
