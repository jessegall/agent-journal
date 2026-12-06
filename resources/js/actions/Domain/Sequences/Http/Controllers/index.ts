import SequencesController from './SequencesController'
import SequenceRunsController from './SequenceRunsController'
import DefineSequenceController from './DefineSequenceController'
import StartSequenceRunController from './StartSequenceRunController'
import ChangeSequenceController from './ChangeSequenceController'

const Controllers = {
    SequencesController: Object.assign(SequencesController, SequencesController),
    SequenceRunsController: Object.assign(SequenceRunsController, SequenceRunsController),
    DefineSequenceController: Object.assign(DefineSequenceController, DefineSequenceController),
    StartSequenceRunController: Object.assign(StartSequenceRunController, StartSequenceRunController),
    ChangeSequenceController: Object.assign(ChangeSequenceController, ChangeSequenceController),
}

export default Controllers