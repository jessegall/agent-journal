import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import nameC96a91 from './name'
import email85aaee from './email'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
export const welcome = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: welcome.url(options),
    method: 'get',
})

welcome.definition = {
    methods: ["get","head"],
    url: '/account-setup',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
welcome.url = (options?: RouteQueryOptions) => {
    return welcome.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
welcome.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: welcome.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
welcome.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: welcome.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
const welcomeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: welcome.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
welcomeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: welcome.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
welcomeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: welcome.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

welcome.form = welcomeForm

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
export const name = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: name.url(options),
    method: 'get',
})

name.definition = {
    methods: ["get","head"],
    url: '/account-setup/name',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
name.url = (options?: RouteQueryOptions) => {
    return name.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
name.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: name.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
name.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: name.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
const nameForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: name.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
nameForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: name.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
nameForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: name.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

name.form = nameForm

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
export const email = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: email.url(options),
    method: 'get',
})

email.definition = {
    methods: ["get","head"],
    url: '/account-setup/email',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
email.url = (options?: RouteQueryOptions) => {
    return email.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
email.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: email.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
email.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: email.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
const emailForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: email.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
emailForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: email.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
emailForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: email.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

email.form = emailForm

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
export const password = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: password.url(options),
    method: 'get',
})

password.definition = {
    methods: ["get","head"],
    url: '/account-setup/password',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
password.url = (options?: RouteQueryOptions) => {
    return password.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
password.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: password.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
password.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: password.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
const passwordForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: password.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
passwordForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: password.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
passwordForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: password.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

password.form = passwordForm

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:23
* @route '/account-setup/password'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: create.url(options),
    method: 'post',
})

create.definition = {
    methods: ["post"],
    url: '/account-setup/password',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:23
* @route '/account-setup/password'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:23
* @route '/account-setup/password'
*/
create.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: create.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:23
* @route '/account-setup/password'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: create.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:23
* @route '/account-setup/password'
*/
createForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: create.url(options),
    method: 'post',
})

create.form = createForm

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
export const twoStep = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: twoStep.url(options),
    method: 'get',
})

twoStep.definition = {
    methods: ["get","head"],
    url: '/account-setup/two-step',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
twoStep.url = (options?: RouteQueryOptions) => {
    return twoStep.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
twoStep.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: twoStep.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
twoStep.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: twoStep.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
const twoStepForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: twoStep.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
twoStepForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: twoStep.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
twoStepForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: twoStep.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

twoStep.form = twoStepForm

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:16
* @route '/account-setup/two-step/scan'
*/
export const scan = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: scan.url(options),
    method: 'get',
})

scan.definition = {
    methods: ["get","head"],
    url: '/account-setup/two-step/scan',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:16
* @route '/account-setup/two-step/scan'
*/
scan.url = (options?: RouteQueryOptions) => {
    return scan.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:16
* @route '/account-setup/two-step/scan'
*/
scan.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: scan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:16
* @route '/account-setup/two-step/scan'
*/
scan.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: scan.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:16
* @route '/account-setup/two-step/scan'
*/
const scanForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: scan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:16
* @route '/account-setup/two-step/scan'
*/
scanForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: scan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:16
* @route '/account-setup/two-step/scan'
*/
scanForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: scan.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

scan.form = scanForm

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
export const backupCodes = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: backupCodes.url(options),
    method: 'get',
})

backupCodes.definition = {
    methods: ["get","head"],
    url: '/account-setup/two-step/backup-codes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
backupCodes.url = (options?: RouteQueryOptions) => {
    return backupCodes.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
backupCodes.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: backupCodes.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
backupCodes.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: backupCodes.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
const backupCodesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: backupCodes.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
backupCodesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: backupCodes.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
backupCodesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: backupCodes.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

backupCodes.form = backupCodesForm

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
export const done = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: done.url(options),
    method: 'get',
})

done.definition = {
    methods: ["get","head"],
    url: '/account-setup/done',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
done.url = (options?: RouteQueryOptions) => {
    return done.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
done.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: done.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
done.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: done.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
const doneForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: done.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
doneForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: done.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
doneForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: done.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

done.form = doneForm

const accountSetup = {
    welcome: Object.assign(welcome, welcome),
    name: Object.assign(name, nameC96a91),
    email: Object.assign(email, email85aaee),
    password: Object.assign(password, password),
    create: Object.assign(create, create),
    twoStep: Object.assign(twoStep, twoStep),
    scan: Object.assign(scan, scan),
    backupCodes: Object.assign(backupCodes, backupCodes),
    done: Object.assign(done, done),
}

export default accountSetup