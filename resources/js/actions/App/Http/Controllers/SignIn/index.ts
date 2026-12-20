import SignInController from './SignInController'
import ConfirmSignInCodeController from './ConfirmSignInCodeController'
import SignOutController from './SignOutController'

const SignIn = {
    SignInController: Object.assign(SignInController, SignInController),
    ConfirmSignInCodeController: Object.assign(ConfirmSignInCodeController, ConfirmSignInCodeController),
    SignOutController: Object.assign(SignOutController, SignOutController),
}

export default SignIn