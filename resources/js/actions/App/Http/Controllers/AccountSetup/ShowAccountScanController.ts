import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:19
* @route '/account-setup/two-step/scan'
*/
const ShowAccountScanController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountScanController.url(options),
    method: 'get',
})

ShowAccountScanController.definition = {
    methods: ["get","head"],
    url: '/account-setup/two-step/scan',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:19
* @route '/account-setup/two-step/scan'
*/
ShowAccountScanController.url = (options?: RouteQueryOptions) => {
    return ShowAccountScanController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:19
* @route '/account-setup/two-step/scan'
*/
ShowAccountScanController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountScanController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:19
* @route '/account-setup/two-step/scan'
*/
ShowAccountScanController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountScanController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:19
* @route '/account-setup/two-step/scan'
*/
const ShowAccountScanControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountScanController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:19
* @route '/account-setup/two-step/scan'
*/
ShowAccountScanControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountScanController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountScanController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountScanController.php:19
* @route '/account-setup/two-step/scan'
*/
ShowAccountScanControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountScanController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountScanController.form = ShowAccountScanControllerForm

export default ShowAccountScanController