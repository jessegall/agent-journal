<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Data\ResourceRequest;
use App\Access\Dtos\AccessDecision;
use App\Access\Dtos\AccessOperationDeclaration;
use App\Access\Enums\ReadEntitlementType;
use App\Actors\Contracts\AgentTextRenderer;
use App\Shell\Enums\ShellAccess;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Support\ScriptKeywordRegistry;
use Domain\Scripts\Support\ScriptObjectRegistry;

/**
 * Why a profile's policy refuses a host action, object read or keyword in its script.
 */
final readonly class ProfileInstructionValidator implements InstructionRefusalValidator
{
    public function __construct(
        private ProfileDefinition $profile,
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ReadEntitlementRegistry $reads,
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
        $read = $this->objects->get($object)->members[$member]->read->key;
        $entitlement = $this->reads->of($read);

        $allowed = match ($entitlement->type) {
            ReadEntitlementType::Resolver => true,
            ReadEntitlementType::Grant => $entitlement->isGrantedBy($this->profile->authorization->grants(...)),
            ReadEntitlementType::Named => $this->profile->authorization->holdsRead($read, null),
        };

        if ($allowed) {
            return null;
        }

        return "The profile does not hold the read {$read}.";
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
