import SignIn from './SignIn'
import RenderPageController from './RenderPageController'
import RunReaderActionController from './RunReaderActionController'
import Settings from './Settings'
import Setup from './Setup'
import Accounts from './Accounts'
import Hooks from './Hooks'
import HomeController from './HomeController'

const Controllers = {
    SignIn: Object.assign(SignIn, SignIn),
    RenderPageController: Object.assign(RenderPageController, RenderPageController),
    RunReaderActionController: Object.assign(RunReaderActionController, RunReaderActionController),
    Settings: Object.assign(Settings, Settings),
    Setup: Object.assign(Setup, Setup),
    Accounts: Object.assign(Accounts, Accounts),
    Hooks: Object.assign(Hooks, Hooks),
    HomeController: Object.assign(HomeController, HomeController),
}

export default Controllers