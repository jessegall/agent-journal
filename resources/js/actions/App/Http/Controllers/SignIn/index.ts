import SignInController from './SignInController'
import SignOutController from './SignOutController'
import SignInPageController from './SignInPageController'

const SignIn = {
    SignInController: Object.assign(SignInController, SignInController),
    SignOutController: Object.assign(SignOutController, SignOutController),
    SignInPageController: Object.assign(SignInPageController, SignInPageController),
}

export default SignIn