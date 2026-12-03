import RulesController from './RulesController'
import ApproveRuleController from './ApproveRuleController'
import DenyRuleController from './DenyRuleController'

const Controllers = {
    RulesController: Object.assign(RulesController, RulesController),
    ApproveRuleController: Object.assign(ApproveRuleController, ApproveRuleController),
    DenyRuleController: Object.assign(DenyRuleController, DenyRuleController),
}

export default Controllers