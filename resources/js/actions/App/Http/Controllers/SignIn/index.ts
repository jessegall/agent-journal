import SignInController from './SignInController'
import SignOutController from './SignOutController'
import ConfirmSignInCodeController from './ConfirmSignInCodeController'

const SignIn = {
    SignInController: Object.assign(SignInController, SignInController),
    SignOutController: Object.assign(SignOutController, SignOutController),
    ConfirmSignInCodeController: Object.assign(ConfirmSignInCodeController, ConfirmSignInCodeController),
}

export default SignIn