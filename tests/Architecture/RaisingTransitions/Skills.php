<?php

declare(strict_types=1);

/**
 * The Skills transitions that raise facts, each called only inside a unit: a command handler, a transaction listener or
 * a model (ModelRaiseCallerTest).
 */
return [
    'DisabledSkill::create',
    'DisabledSkill::enable',
    'ProfileSkill::changeAccess',
    'ProfileSkill::create',
    'Skill::makeCurrent',
    'Skill::retire',
    'SkillGeneration::retire',
    'SkillReadEntry::create',
    'SkillRefreshRequest::publish',
];
