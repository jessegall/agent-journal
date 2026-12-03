import ShowAssignmentController from './ShowAssignmentController'
import AssignRecordController from './AssignRecordController'
import ReassignRecordController from './ReassignRecordController'
import UnassignRecordController from './UnassignRecordController'
import EnableAutoAssignmentController from './EnableAutoAssignmentController'
import ConfigureAutoAssignmentController from './ConfigureAutoAssignmentController'
import DisableAutoAssignmentController from './DisableAutoAssignmentController'
import ShowAutoAssignmentController from './ShowAutoAssignmentController'
import ListAutoAssignmentsController from './ListAutoAssignmentsController'
import AutoAssignmentCandidatesController from './AutoAssignmentCandidatesController'

const Assignments = {
    ShowAssignmentController: Object.assign(ShowAssignmentController, ShowAssignmentController),
    AssignRecordController: Object.assign(AssignRecordController, AssignRecordController),
    ReassignRecordController: Object.assign(ReassignRecordController, ReassignRecordController),
    UnassignRecordController: Object.assign(UnassignRecordController, UnassignRecordController),
    EnableAutoAssignmentController: Object.assign(EnableAutoAssignmentController, EnableAutoAssignmentController),
    ConfigureAutoAssignmentController: Object.assign(ConfigureAutoAssignmentController, ConfigureAutoAssignmentController),
    DisableAutoAssignmentController: Object.assign(DisableAutoAssignmentController, DisableAutoAssignmentController),
    ShowAutoAssignmentController: Object.assign(ShowAutoAssignmentController, ShowAutoAssignmentController),
    ListAutoAssignmentsController: Object.assign(ListAutoAssignmentsController, ListAutoAssignmentsController),
    AutoAssignmentCandidatesController: Object.assign(AutoAssignmentCandidatesController, AutoAssignmentCandidatesController),
}

export default Assignments