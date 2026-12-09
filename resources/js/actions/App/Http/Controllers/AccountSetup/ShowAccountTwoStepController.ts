import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
const ShowAccountTwoStepController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountTwoStepController.url(options),
    method: 'get',
})

ShowAccountTwoStepController.definition = {
    methods: ["get","head"],
    url: '/account-setup/two-step',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
ShowAccountTwoStepController.url = (options?: RouteQueryOptions) => {
    return ShowAccountTwoStepController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
ShowAccountTwoStepController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAccountTwoStepController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
ShowAccountTwoStepController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAccountTwoStepController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
const ShowAccountTwoStepControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountTwoStepController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
ShowAccountTwoStepControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountTwoStepController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountSetup\ShowAccountTwoStepController::__invoke
* @see app/Http/Controllers/AccountSetup/ShowAccountTwoStepController.php:16
* @route '/account-setup/two-step'
*/
ShowAccountTwoStepControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAccountTwoStepController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAccountTwoStepController.form = ShowAccountTwoStepControllerForm

export default ShowAccountTwoStepController