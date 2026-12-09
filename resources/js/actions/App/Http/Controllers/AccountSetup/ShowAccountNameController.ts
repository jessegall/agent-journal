import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
const ShowAccountNameController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountNameController.url(options),
    method: 'get',
})

ShowAccountNameController.definition = {
    methods: ["get","head"],
    url: '/account-setup/name',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
ShowAccountNameController.url = (options?: RouteQueryOptions) => {
    return ShowAccountNameController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
ShowAccountNameController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountNameController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
ShowAccountNameController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountNameController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
const ShowAccountNameControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountNameController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
ShowAccountNameControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountNameController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountNameController.php:16
* @route '/account-setup/name'
*/
ShowAccountNameControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountNameController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountNameController.form = ShowAccountNameControllerForm

export default ShowAccountNameController