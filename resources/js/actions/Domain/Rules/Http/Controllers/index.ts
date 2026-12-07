import RulesController from './RulesController'
import ApproveRuleController from './ApproveRuleController'
import DenyRuleController from './DenyRuleController'
import RemoveRuleController from './RemoveRuleController'

const Controllers = {
    RulesController: Object.assign(RulesController, RulesController),
    ApproveRuleController: Object.assign(ApproveRuleController, ApproveRuleController),
    DenyRuleController: Object.assign(DenyRuleController, DenyRuleController),
    RemoveRuleController: Object.assign(RemoveRuleController, RemoveRuleController),
}

export default Controllers