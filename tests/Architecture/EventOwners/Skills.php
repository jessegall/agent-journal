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
        'role' => EventRole::RowFact,
        'owner' => ['Skill::makeCurrent', 'Skill::retireBy'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SkillsChanged('skill', 2),
    ],
    SkillRead::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SkillReadEntry::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SkillRead('session', 'journal', ReadEvidence::FullFileRead, 1, $sampleOrigin()),
    ],
    SkillReadForgotten::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SkillReadEntry::forget',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SkillReadForgotten('session', 'journal'),
    ],
    SkillReadRequested::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Skills/SkillReadRequester.php',
        ],
    ],
    SkillGenerationRetired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SkillGeneration::retire',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SkillGenerationRetired('generation'),
    ],
    SkillDisabled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DisabledSkill::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SkillDisabled('journal-shell'),
    ],
    SkillEnabled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'DisabledSkill::enable',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SkillEnabled('journal-shell'),
    ],
    ProfileSkillAccessChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['ProfileSkill::create', 'ProfileSkill::changeAccess'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProfileSkillAccessChanged('profile', 'journal-shell', SkillAccess::Mandatory),
    ],
    SkillRefreshPublished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SkillRefreshRequest::publish',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SkillRefreshPublished('request'),
    ],
];
