import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
const ShowAccountEmailController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountEmailController.url(options),
    method: 'get',
})

ShowAccountEmailController.definition = {
    methods: ["get","head"],
    url: '/account-setup/email',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
ShowAccountEmailController.url = (options?: RouteQueryOptions) => {
    return ShowAccountEmailController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
ShowAccountEmailController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountEmailController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
ShowAccountEmailController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountEmailController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
const ShowAccountEmailControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountEmailController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
ShowAccountEmailControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountEmailController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountEmailController.php:16
* @route '/account-setup/email'
*/
ShowAccountEmailControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountEmailController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountEmailController.form = ShowAccountEmailControllerForm

export default ShowAccountEmailController