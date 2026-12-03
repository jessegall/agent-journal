import SequencesController from './SequencesController'
import DefineSequenceController from './DefineSequenceController'
import ChangeSequenceController from './ChangeSequenceController'

const Controllers = {
    SequencesController: Object.assign(SequencesController, SequencesController),
    DefineSequenceController: Object.assign(DefineSequenceController, DefineSequenceController),
    ChangeSequenceController: Object.assign(ChangeSequenceController, ChangeSequenceController),
}

export default Controllers