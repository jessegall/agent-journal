import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
const ShowAccountWelcomeController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountWelcomeController.url(options),
    method: 'get',
})

ShowAccountWelcomeController.definition = {
    methods: ["get","head"],
    url: '/account-setup',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
ShowAccountWelcomeController.url = (options?: RouteQueryOptions) => {
    return ShowAccountWelcomeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
ShowAccountWelcomeController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountWelcomeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
ShowAccountWelcomeController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountWelcomeController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
const ShowAccountWelcomeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountWelcomeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
ShowAccountWelcomeControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountWelcomeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountWelcomeController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountWelcomeController.php:16
* @route '/account-setup'
*/
ShowAccountWelcomeControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountWelcomeController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountWelcomeController.form = ShowAccountWelcomeControllerForm

export default ShowAccountWelcomeController