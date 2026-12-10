<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Deprecated\Access\Data\ResourceRequest;
use App\Deprecated\Access\Dtos\AccessDecision;
use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Shell\Enums\ShellAccess;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Support\ScriptKeywordRegistry;

/**
 * Why a profile's policy refuses a host action or keyword in its script; every object read is allowed.
 *
 * @deprecated
 */
final readonly class ProfileInstructionValidator implements InstructionRefusalValidator
{
    public function __construct(
        private ProfileDefinition $profile,
        private ScriptKeywordRegistry $keywords,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @param  list<ShellAccess>  $accesses
     */
    public function ofHostAction(string $name, array $accesses): string|null
    {
        $operation = new AccessOperationDeclaration('script', $name, $accesses, [ResourceRequest::path('.')], [], 1);
        $decision = $this->profile->start->decide($operation);

        if ($this->hasAllowedInstruction($decision)) {
            return null;
        }

        return $this->texts->render($decision->reason);
    }

    public function ofRead(string $object, string $member): string|null
    {
        return null;
    }

    public function ofKeyword(string $keyword): string|null
    {
        $definition = $this->keywords->get($keyword)->definition;
        $effects = $definition instanceof ScriptKeywordDefinition ? $definition->effects : [];

        foreach ($effects as $effect) {
            $refusal = $this->ofHostAction($effect->value, [ShellAccess::Execute]);

            if ($refusal !== null) {
                return $refusal;
            }
        }

        return null;
    }

    private function hasAllowedInstruction(AccessDecision $decision): bool
    {
        return (bool) ($decision->isAllowed);
    }
}
