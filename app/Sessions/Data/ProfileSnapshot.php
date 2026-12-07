<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Access\Contracts\Policy;
use App\Access\Dtos\AccessDecision;
use App\Access\Dtos\AccessOperationDeclaration;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Sessions\Concerns\IncludesProfileContent;
use App\Sessions\Dtos\ProfileContent;
use App\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

/**
 * One immutable revision of a profile as a start reads it: its type, instructions, default model, skill lists and
 * start policy. A null skill allowlist means every applicable skill; an empty one means none.
 */
final class ProfileSnapshot extends Data
{
    use IncludesProfileContent;

    public function __construct(
        public readonly StartProfileKey $key,
        public readonly int $revision,
        #[Hidden]
        public readonly ProfileContent $content,
    ) {}

    /**
     * Whether an agent of this revision runs attached to its terminal, as the main agent does; a subagent's does not.
     */
    public function isAttachable(): bool
    {
        return $this->base->isAttachable();
    }

    /**
     * What this revision lets a start run, from its access declaration.
     */
    public function processGrants(): ProcessGrant
    {
        return $this->start->access->processes;
    }

    public function allowsOperation(AccessOperationDeclaration $operation): bool
    {
        return $this->start->allowsOperation($operation);
    }

    /**
     * Whether the profile admits this application command.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command, Authorize $authorize): AccessDecision
    {
        return $this->authorization->admits($command, $authorize);
    }

    /**
     * Whether the profile's start policy refuses this operation or read by name, whatever else grants it.
     */
    public function deniesOperation(string $name): bool
    {
        return in_array($name, $this->start->access->denials, true);
    }

    /**
     * @param  class-string<Policy>  $policy
     */
    public function grants(string $policy, AccessType $access): bool
    {
        return $this->authorization->grants($policy, $access);
    }
}
