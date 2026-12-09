import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
const ShowAccountDoneController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountDoneController.url(options),
    method: 'get',
})

ShowAccountDoneController.definition = {
    methods: ["get","head"],
    url: '/account-setup/done',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
ShowAccountDoneController.url = (options?: RouteQueryOptions) => {
    return ShowAccountDoneController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
ShowAccountDoneController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountDoneController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
ShowAccountDoneController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountDoneController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
const ShowAccountDoneControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountDoneController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
ShowAccountDoneControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountDoneController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountDoneController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountDoneController.php:16
* @route '/account-setup/done'
*/
ShowAccountDoneControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountDoneController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountDoneController.form = ShowAccountDoneControllerForm

export default ShowAccountDoneController