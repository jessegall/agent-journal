import SkillsController from './SkillsController'
import TurnSkillOnController from './TurnSkillOnController'
import TurnSkillOffController from './TurnSkillOffController'
import SetSkillAccessController from './SetSkillAccessController'

const Skills = {
    SkillsController: Object.assign(SkillsController, SkillsController),
    TurnSkillOnController: Object.assign(TurnSkillOnController, TurnSkillOnController),
    TurnSkillOffController: Object.assign(TurnSkillOffController, TurnSkillOffController),
    SetSkillAccessController: Object.assign(SetSkillAccessController, SetSkillAccessController),
}

export default Skills