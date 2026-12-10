import SignIn from './SignIn'
import Setup from './Setup'
import Hooks from './Hooks'

const Controllers = {
    SignIn: Object.assign(SignIn, SignIn),
    Setup: Object.assign(Setup, Setup),
    Hooks: Object.assign(Hooks, Hooks),
}

export default Controllers