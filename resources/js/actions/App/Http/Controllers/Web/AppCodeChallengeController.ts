import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\AppCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/AppCodeChallengeController.php:17
* @route '/two-factor-challenge'
*/
const AppCodeChallengeController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AppCodeChallengeController.url(options),
    method: 'get',
})

AppCodeChallengeController.definition = {
    methods: ["get","head"],
    url: '/two-factor-challenge',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\AppCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/AppCodeChallengeController.php:17
* @route '/two-factor-challenge'
*/
AppCodeChallengeController.url = (options?: RouteQueryOptions) => {
    return AppCodeChallengeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\AppCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/AppCodeChallengeController.php:17
* @route '/two-factor-challenge'
*/
AppCodeChallengeController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AppCodeChallengeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\AppCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/AppCodeChallengeController.php:17
* @route '/two-factor-challenge'
*/
AppCodeChallengeController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AppCodeChallengeController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\AppCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/AppCodeChallengeController.php:17
* @route '/two-factor-challenge'
*/
const AppCodeChallengeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppCodeChallengeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\AppCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/AppCodeChallengeController.php:17
* @route '/two-factor-challenge'
*/
AppCodeChallengeControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppCodeChallengeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\AppCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/AppCodeChallengeController.php:17
* @route '/two-factor-challenge'
*/
AppCodeChallengeControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppCodeChallengeController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AppCodeChallengeController.form = AppCodeChallengeControllerForm

export default AppCodeChallengeController