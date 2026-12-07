<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Skills\Enums\ReadEvidence;
use App\Skills\Enums\SkillAccess;
use App\Skills\Events\ProfileSkillAccessChanged;
use App\Skills\Events\SkillDisabled;
use App\Skills\Events\SkillEnabled;
use App\Skills\Events\SkillGenerationRetired;
use App\Skills\Events\SkillRead;
use App\Skills\Events\SkillReadForgotten;
use App\Skills\Events\SkillReadRequested;
use App\Skills\Events\SkillRefreshPublished;
use App\Skills\Events\SkillsChanged;
use App\Skills\Models\SkillReadEntry;
use App\States\Data\ChangeOrigin;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Skills with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
$sampleOrigin = fn () => ChangeOrigin::of(
    '01jzzzzzzzzzzzzzzzzzzzzzzz',
    new RecordIdentity(SkillReadEntry::linkType(), '01jzzzzzzzzzzzzzzzzzzzzzzz'),
    CarbonImmutable::now(),
    ActorReference::forAgent('agent'),
    null,
);

return [
    SkillsChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['Skill::makeCurrent', 'Skill::retireBy'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SkillsChanged('skill', 2),
    ],
    SkillRead::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SkillReadEntry::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SkillRead('session', 'journal', ReadEvidence::FullFileRead, 1, $sampleOrigin()),
    ],
    SkillReadForgotten::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SkillReadEntry::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SkillReadForgotten('session', 'journal'),
    ],
    SkillReadRequested::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Skills/SkillReadRequester.php',
        ],
    ],
    SkillGenerationRetired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SkillGeneration::retire',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SkillGenerationRetired('generation'),
    ],
    SkillDisabled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'DisabledSkill::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SkillDisabled('journal-shell'),
    ],
    SkillEnabled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'DisabledSkill::enable',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SkillEnabled('journal-shell'),
    ],
    ProfileSkillAccessChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['ProfileSkill::create', 'ProfileSkill::changeAccess', 'ProfileSkill::remove'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProfileSkillAccessChanged('profile', 'journal-shell', SkillAccess::Mandatory),
    ],
    SkillRefreshPublished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SkillRefreshRequest::publish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SkillRefreshPublished('request'),
    ],
];
