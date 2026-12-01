<?php

declare(strict_types=1);

/**
 * The Skills transitions that raise facts, each called only inside a unit: a command handler, a transaction listener or
 * a model (ModelRaiseCallerTest).
 */
return [
    'DisabledSkill::disable',
    'DisabledSkill::enable',
    'ProfileSkill::changeAccess',
    'ProfileSkill::record',
    'Skill::makeCurrent',
    'Skill::retireBy',
    'SkillGeneration::retire',
    'SkillReadEntry::create',
];
