import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
const ShowAccountPasswordController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountPasswordController.url(options),
    method: 'get',
})

ShowAccountPasswordController.definition = {
    methods: ["get","head"],
    url: '/account-setup/password',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
ShowAccountPasswordController.url = (options?: RouteQueryOptions) => {
    return ShowAccountPasswordController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
ShowAccountPasswordController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountPasswordController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
ShowAccountPasswordController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountPasswordController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
const ShowAccountPasswordControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountPasswordController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
ShowAccountPasswordControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountPasswordController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountPasswordController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountPasswordController.php:16
* @route '/account-setup/password'
*/
ShowAccountPasswordControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountPasswordController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountPasswordController.form = ShowAccountPasswordControllerForm

export default ShowAccountPasswordController