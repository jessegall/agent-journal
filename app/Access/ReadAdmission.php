<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\ReadAdmission as ReadAdmissionContract;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Data\SessionAuthorization;
use App\Access\Dtos\AccessDecision;
use App\Access\Dtos\ReadEntitlement;
use App\Access\Dtos\StartProfileAuthority;
use App\Access\Enums\AccessRuleType;
use App\Access\Enums\ReadEntitlementType;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Dtos\AgentText;
use App\Sessions\Data\ProfileSnapshot;
use App\Shell\Dtos\AllowedNameList;
use App\Support\Reads\Data\ReadRequest;

/**
 * Whether the caller's profile may run a read: an explicit denial refuses, then the read's declared entitlement
 * decides. Only a named read the open state asks for, on the exact recovery call, passes without its entitlement.
 */
final readonly class ReadAdmission implements ReadAdmissionContract
{
    public function __construct(
        private CurrentActor $actors,
        private ReadEntitlementRegistry $reads,
    ) {}

    public function assess(ReadRequest $request): AccessDecision
    {
        return $this->actors->startProfileAuthority()->map(
            fn (StartProfileAuthority $authority) => $this->assessForProfile($request, $authority->profile),
        )->getOrCall(fn () => AccessDecision::allowed(
            AccessRuleType::ScopeGrant,
            AgentText::of('core.access.no_profile_limits_read'),
        ));
    }

    private function assessForProfile(ReadRequest $request, ProfileSnapshot $profile): AccessDecision
    {

        if ($profile->deniesOperation($request->name)) {
            $agentText = AgentText::of('core.access.profile_denies', ['name' => $request->name]);

            return AccessDecision::refused(
                AccessRuleType::ExplicitDenial,
                $agentText,
            );
        }

        $entitlement = $this->reads->of($request->name);

        return match ($entitlement->type) {
            ReadEntitlementType::Resolver => self::resolverRead($request),
            ReadEntitlementType::Grant => $this->scopeDecision($entitlement, $profile, $request),
            ReadEntitlementType::Named => $this->namedRead($request, $profile->authorization),
        };
    }

    private static function resolverRead(ReadRequest $request): AccessDecision
    {
        $agentText = AgentText::of('core.access.resolver_checks_records', ['name' => $request->name]);

        return AccessDecision::allowed(AccessRuleType::ScopeGrant, $agentText);
    }

    private function namedRead(ReadRequest $request, SessionAuthorization $authorization): AccessDecision
    {
        return $this->named($request, $authorization->holdsRead($request->name, $request->target));
    }

    /**
     * The targets the caller may run the named read for: every one without a start profile, through a read that
     * checks each record itself or through the policy grant; else those the profile's scoped reads name.
     */
    public function allowedTargets(string $name): AllowedNameList
    {
        return $this->actors->startProfileAuthority()->map(
            fn (StartProfileAuthority $authority) => $this->allowedTargetsForProfile($name, $authority->profile),
        )->getOrCall(fn () => AllowedNameList::all());
    }

    private function allowedTargetsForProfile(string $name, ProfileSnapshot $profile): AllowedNameList
    {

        if ($profile->deniesOperation($name)) {
            return AllowedNameList::only([]);
        }

        $entitlement = $this->reads->of($name);

        return match ($entitlement->type) {
            ReadEntitlementType::Resolver => AllowedNameList::all(),
            ReadEntitlementType::Grant => $this->grantedNames($entitlement, $profile, $name),
            ReadEntitlementType::Named => $profile->authorization->readTargets($name),
        };
    }

    /**
     * A granted read the policy grant does not cover still runs for a target the profile holds it for, and its
     * discovery runs while the profile holds it for any target, so a grant for task A needs no placeholder id.
     */
    private function scoped(ReadRequest $request, SessionAuthorization $authorization): AccessDecision
    {
        if (self::holds($authorization->readTargets($request->name), $request)) {
            $agentText = AgentText::of('core.access.profile_holds_for_it', ['name' => $request->name]);

            return AccessDecision::allowed(
                AccessRuleType::OperationGrant,
                $agentText,
            );
        }

        $agentText = AgentText::of('core.access.profile_does_not_grant', ['name' => $request->name]);

        return AccessDecision::refused(
            AccessRuleType::NotGranted,
            $agentText,
        );
    }

    private static function holds(AllowedNameList $targets, ReadRequest $request): bool
    {
        if (self::isDiscoveryRequest($request)) {
            return ! $targets->hasNoneAllowed();
        }

        if ($request->target === null) {
            return ! $targets->isRestricted();
        }

        return $targets->admits($request->target);
    }

    private function named(ReadRequest $request, bool $isHeld): AccessDecision
    {
        if ($isHeld) {
            $agentText = AgentText::of('core.access.profile_holds', ['name' => $request->name]);

            return AccessDecision::allowed(
                AccessRuleType::OperationGrant,
                $agentText,
            );
        }

        $agentText = AgentText::of('core.access.profile_does_not_hold', ['name' => $request->name]);

        return AccessDecision::refused(
            AccessRuleType::NotGranted,
            $agentText,
        );
    }

    private function grantedNames(ReadEntitlement $entitlement, ProfileSnapshot $profile, string $name): AllowedNameList
    {
        if ($entitlement->isGrantedBy($profile->authorization->grants(...))) {
            return AllowedNameList::all();
        }

        return $profile->authorization->readTargets($name);
    }

    private function scopeDecision(
        ReadEntitlement $entitlement,
        ProfileSnapshot $profile,
        ReadRequest $request,
    ): AccessDecision {
        if ($entitlement->isGrantedBy($profile->authorization->grants(...))) {
            $reason = AgentText::of('core.access.profile_grants_read');

            return AccessDecision::allowed(AccessRuleType::ScopeGrant, $reason);
        }

        return $this->scoped($request, $profile->authorization);
    }

    private static function isDiscoveryRequest(\App\Support\Reads\Data\ReadRequest $request): bool
    {
        return (bool) ($request->isDiscovery);
    }
}
