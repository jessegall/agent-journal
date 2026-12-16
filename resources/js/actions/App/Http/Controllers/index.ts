import SignIn from './SignIn'
import RunReaderActionController from './RunReaderActionController'
import Settings from './Settings'
import Publishing from './Publishing'
import Setup from './Setup'
import Accounts from './Accounts'
import Hooks from './Hooks'
import Records from './Records'
import HomeController from './HomeController'
import RenderPageController from './RenderPageController'

const Controllers = {
    SignIn: Object.assign(SignIn, SignIn),
    RunReaderActionController: Object.assign(RunReaderActionController, RunReaderActionController),
    Settings: Object.assign(Settings, Settings),
    Publishing: Object.assign(Publishing, Publishing),
    Setup: Object.assign(Setup, Setup),
    Accounts: Object.assign(Accounts, Accounts),
    Hooks: Object.assign(Hooks, Hooks),
    Records: Object.assign(Records, Records),
    HomeController: Object.assign(HomeController, HomeController),
    RenderPageController: Object.assign(RenderPageController, RenderPageController),
}

export default Controllers