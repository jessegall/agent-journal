import PlansController from './PlansController'
import StartPlanController from './StartPlanController'
import CreatePlanPageController from './CreatePlanPageController'
import CancelPlanPageController from './CancelPlanPageController'
import SuggestPlanGraphPageController from './SuggestPlanGraphPageController'
import ApplyPlanGraphPageController from './ApplyPlanGraphPageController'
import UndoPlanGraphPageController from './UndoPlanGraphPageController'
import AssignPlanWorkPageController from './AssignPlanWorkPageController'
import ReassignPlanWorkPageController from './ReassignPlanWorkPageController'
import FinishPlanPageController from './FinishPlanPageController'
import RequestPlanReviewPageController from './RequestPlanReviewPageController'
import CancelPlanReviewPageController from './CancelPlanReviewPageController'
import ApprovePlanReviewPageController from './ApprovePlanReviewPageController'
import RequestPlanChangesPageController from './RequestPlanChangesPageController'

const Controllers = {
    PlansController: Object.assign(PlansController, PlansController),
    StartPlanController: Object.assign(StartPlanController, StartPlanController),
    CreatePlanPageController: Object.assign(CreatePlanPageController, CreatePlanPageController),
    CancelPlanPageController: Object.assign(CancelPlanPageController, CancelPlanPageController),
    SuggestPlanGraphPageController: Object.assign(SuggestPlanGraphPageController, SuggestPlanGraphPageController),
    ApplyPlanGraphPageController: Object.assign(ApplyPlanGraphPageController, ApplyPlanGraphPageController),
    UndoPlanGraphPageController: Object.assign(UndoPlanGraphPageController, UndoPlanGraphPageController),
    AssignPlanWorkPageController: Object.assign(AssignPlanWorkPageController, AssignPlanWorkPageController),
    ReassignPlanWorkPageController: Object.assign(ReassignPlanWorkPageController, ReassignPlanWorkPageController),
    FinishPlanPageController: Object.assign(FinishPlanPageController, FinishPlanPageController),
    RequestPlanReviewPageController: Object.assign(RequestPlanReviewPageController, RequestPlanReviewPageController),
    CancelPlanReviewPageController: Object.assign(CancelPlanReviewPageController, CancelPlanReviewPageController),
    ApprovePlanReviewPageController: Object.assign(ApprovePlanReviewPageController, ApprovePlanReviewPageController),
    RequestPlanChangesPageController: Object.assign(RequestPlanChangesPageController, RequestPlanChangesPageController),
}

export default Controllers