import SignIn from './SignIn'
import Passwords from './Passwords'
import Settings from './Settings'
import Users from './Users'
import Publishing from './Publishing'
import ShowProcessProgressController from './ShowProcessProgressController'
import Setup from './Setup'
import Accounts from './Accounts'
import Hooks from './Hooks'
import Records from './Records'
import Texts from './Texts'
import HomeController from './HomeController'
import ShowSenderController from './ShowSenderController'
import ShowInstallerController from './ShowInstallerController'
import ReadTabController from './ReadTabController'
import RenderPageController from './RenderPageController'
import OpenChildCardController from './OpenChildCardController'
import ShowExampleController from './ShowExampleController'
import RunReaderActionController from './RunReaderActionController'

const Controllers = {
    SignIn: Object.assign(SignIn, SignIn),
    Passwords: Object.assign(Passwords, Passwords),
    Settings: Object.assign(Settings, Settings),
    Users: Object.assign(Users, Users),
    Publishing: Object.assign(Publishing, Publishing),
    ShowProcessProgressController: Object.assign(ShowProcessProgressController, ShowProcessProgressController),
    Setup: Object.assign(Setup, Setup),
    Accounts: Object.assign(Accounts, Accounts),
    Hooks: Object.assign(Hooks, Hooks),
    Records: Object.assign(Records, Records),
    Texts: Object.assign(Texts, Texts),
    HomeController: Object.assign(HomeController, HomeController),
    ShowSenderController: Object.assign(ShowSenderController, ShowSenderController),
    ShowInstallerController: Object.assign(ShowInstallerController, ShowInstallerController),
    ReadTabController: Object.assign(ReadTabController, ReadTabController),
    RenderPageController: Object.assign(RenderPageController, RenderPageController),
    OpenChildCardController: Object.assign(OpenChildCardController, OpenChildCardController),
    ShowExampleController: Object.assign(ShowExampleController, ShowExampleController),
    RunReaderActionController: Object.assign(RunReaderActionController, RunReaderActionController),
}

export default Controllers