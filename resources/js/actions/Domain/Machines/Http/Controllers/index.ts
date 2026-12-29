import OfferMachineController from './OfferMachineController'
import ConnectMachineController from './ConnectMachineController'
import ShowMachineScriptController from './ShowMachineScriptController'
import ShowMachineProgramController from './ShowMachineProgramController'
import ShowServiceStateController from './ShowServiceStateController'
import RecordServiceReportController from './RecordServiceReportController'

const Controllers = {
    OfferMachineController: Object.assign(OfferMachineController, OfferMachineController),
    ConnectMachineController: Object.assign(ConnectMachineController, ConnectMachineController),
    ShowMachineScriptController: Object.assign(ShowMachineScriptController, ShowMachineScriptController),
    ShowMachineProgramController: Object.assign(ShowMachineProgramController, ShowMachineProgramController),
    ShowServiceStateController: Object.assign(ShowServiceStateController, ShowServiceStateController),
    RecordServiceReportController: Object.assign(RecordServiceReportController, RecordServiceReportController),
}

export default Controllers