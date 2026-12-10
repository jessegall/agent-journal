import SignIn from './SignIn'
import Setup from './Setup'
import Hooks from './Hooks'
import HomeController from './HomeController'

const Controllers = {
    SignIn: Object.assign(SignIn, SignIn),
    Setup: Object.assign(Setup, Setup),
    Hooks: Object.assign(Hooks, Hooks),
    HomeController: Object.assign(HomeController, HomeController),
}

export default Controllers