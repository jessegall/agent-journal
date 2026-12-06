import ShowAssignmentController from './ShowAssignmentController'
import AssignRecordController from './AssignRecordController'
import ReassignRecordController from './ReassignRecordController'
import UnassignRecordController from './UnassignRecordController'

const Assignments = {
    ShowAssignmentController: Object.assign(ShowAssignmentController, ShowAssignmentController),
    AssignRecordController: Object.assign(AssignRecordController, AssignRecordController),
    ReassignRecordController: Object.assign(ReassignRecordController, ReassignRecordController),
    UnassignRecordController: Object.assign(UnassignRecordController, UnassignRecordController),
}

export default Assignments