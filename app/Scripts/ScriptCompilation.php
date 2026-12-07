<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Data\ResourceRequest;
use App\Access\Dtos\AccessOperationDeclaration;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Enums\AccessType;
use App\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Enums\DiagnosticCode;
use App\Profiles\Enums\ReadEntitlementType;
use App\Scripts\Contracts\InstructionRefusalCheck;
use App\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use App\Scripts\Contracts\ScriptCompilation as ScriptCompilationContract;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Dtos\ScriptKeywordDefinition;
use App\Scripts\Exceptions\InvalidScript;
use App\Scripts\Exceptions\ScriptSyntaxError;

final readonly class ScriptCompilation implements InstructionRefusalCheck, ScriptCompilationContract
{
    public function __construct(
        private ScriptCheckerContract $checks,
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ReadEntitlementRegistry $reads,
        private AgentTextRenderer $texts,
    ) {}

    public function compile(ScriptSource $source): CompiledScript
    {
        $check = $this->checks->check($source);

        if ($check->compiled === null) {
            throw InvalidScript::withDiagnostics($check->diagnostics);
        }

        return $check->compiled;
    }

    /**
     * Compiles a profile's script and checks each instruction by its own right: a named host command and a keyword's
     * effect against the profile's host scope, an object read against its read entitlement; a refused operand keeps
     * its source range.
     */
    public function compileForProfile(ScriptSource $source, ProfileDefinition $profile): CompiledScript
    {
        $compiled = $this->compile($source);

        foreach ($compiled->instructions as $instruction) {
            $refusal = $instruction->operand->refusalFor($this, $profile, $instruction->keyword);

            if ($refusal !== null) {
                $failure = ScriptSyntaxError::at(DiagnosticCode::CommandNotAllowed, $instruction->source, $refusal);

                throw InvalidScript::withDiagnostics([$failure->diagnostic]);
            }
        }

        return $compiled;
    }

    /**
     * @param  list<AccessType>  $accesses
     */
    public function ofHostAction(ProfileDefinition $profile, string $name, array $accesses): string|null
    {
        $operation = new AccessOperationDeclaration('script', $name, $accesses, [ResourceRequest::path('.')], [], 1);
        $decision = $profile->start->decide($operation);

        if ($decision->isAllowed) {
            return null;
        }

        return $this->texts->render($decision->reason);
    }

    public function ofRead(ProfileDefinition $profile, string $object, string $member): string|null
    {
        $read = $this->objects->get($object)->members[$member]->read->key;
        $entitlement = $this->reads->of($read);

        $allowed = match ($entitlement->type) {
            ReadEntitlementType::Resolver => true,
            ReadEntitlementType::Grant => $entitlement->isGrantedBy($profile->authorization->grants(...)),
            ReadEntitlementType::Named => $profile->authorization->holdsRead($read, null),
        };

        if ($allowed) {
            return null;
        }

        return "The profile does not hold the read {$read}.";
    }

    public function ofKeyword(ProfileDefinition $profile, string $keyword): string|null
    {
        $definition = $this->keywords->get($keyword)->definition;
        $effects = $definition instanceof ScriptKeywordDefinition ? $definition->effects : [];

        foreach ($effects as $effect) {
            $refusal = $this->ofHostAction($profile, $effect->value, [AccessType::Execute]);

            if ($refusal !== null) {
                return $refusal;
            }
        }

        return null;
    }
}
