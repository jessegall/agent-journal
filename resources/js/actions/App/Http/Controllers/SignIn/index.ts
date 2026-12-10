import SignInController from './SignInController'
import SignOutController from './SignOutController'

const SignIn = {
    SignInController: Object.assign(SignInController, SignInController),
    SignOutController: Object.assign(SignOutController, SignOutController),
}

export default SignIn