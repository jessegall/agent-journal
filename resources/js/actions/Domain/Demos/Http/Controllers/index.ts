import OpenDemoDoorController from './OpenDemoDoorController'
import CheckDemoDoorController from './CheckDemoDoorController'
import UseDemoDoorController from './UseDemoDoorController'
import WakeDemoController from './WakeDemoController'
import StartDemoController from './StartDemoController'
import AskDemoTicketController from './AskDemoTicketController'
import StopDemoController from './StopDemoController'
import DeleteDemoController from './DeleteDemoController'

const Controllers = {
    OpenDemoDoorController: Object.assign(OpenDemoDoorController, OpenDemoDoorController),
    CheckDemoDoorController: Object.assign(CheckDemoDoorController, CheckDemoDoorController),
    UseDemoDoorController: Object.assign(UseDemoDoorController, UseDemoDoorController),
    WakeDemoController: Object.assign(WakeDemoController, WakeDemoController),
    StartDemoController: Object.assign(StartDemoController, StartDemoController),
    AskDemoTicketController: Object.assign(AskDemoTicketController, AskDemoTicketController),
    StopDemoController: Object.assign(StopDemoController, StopDemoController),
    DeleteDemoController: Object.assign(DeleteDemoController, DeleteDemoController),
}

export default Controllers