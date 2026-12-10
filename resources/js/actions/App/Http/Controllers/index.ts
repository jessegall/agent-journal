import SignIn from './SignIn'
import RenderPageController from './RenderPageController'
import Setup from './Setup'
import Hooks from './Hooks'
import HomeController from './HomeController'

const Controllers = {
    SignIn: Object.assign(SignIn, SignIn),
    RenderPageController: Object.assign(RenderPageController, RenderPageController),
    Setup: Object.assign(Setup, Setup),
    Hooks: Object.assign(Hooks, Hooks),
    HomeController: Object.assign(HomeController, HomeController),
}

export default Controllers