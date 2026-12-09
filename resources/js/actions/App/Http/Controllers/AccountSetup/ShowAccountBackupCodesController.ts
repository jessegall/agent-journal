import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
const ShowAccountBackupCodesController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountBackupCodesController.url(options),
    method: 'get',
})

ShowAccountBackupCodesController.definition = {
    methods: ["get","head"],
    url: '/account-setup/two-step/backup-codes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
ShowAccountBackupCodesController.url = (options?: RouteQueryOptions) => {
    return ShowAccountBackupCodesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
ShowAccountBackupCodesController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountBackupCodesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
ShowAccountBackupCodesController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountBackupCodesController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
const ShowAccountBackupCodesControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountBackupCodesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
ShowAccountBackupCodesControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountBackupCodesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountBackupCodesController.php:16
* @route '/account-setup/two-step/backup-codes'
*/
ShowAccountBackupCodesControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountBackupCodesController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountBackupCodesController.form = ShowAccountBackupCodesControllerForm

export default ShowAccountBackupCodesController