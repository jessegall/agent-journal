import SkillsController from './SkillsController'
import TurnSkillOnController from './TurnSkillOnController'
import TurnSkillOffController from './TurnSkillOffController'

const Skills = {
    SkillsController: Object.assign(SkillsController, SkillsController),
    TurnSkillOnController: Object.assign(TurnSkillOnController, TurnSkillOnController),
    TurnSkillOffController: Object.assign(TurnSkillOffController, TurnSkillOffController),
}

export default Skills