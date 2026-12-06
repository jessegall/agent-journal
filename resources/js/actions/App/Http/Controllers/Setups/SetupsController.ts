import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
const SetupsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SetupsController.url(options),
    method: 'get',
})

SetupsController.definition = {
    methods: ["get","head"],
    url: '/settings/setups',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
SetupsController.url = (options?: RouteQueryOptions) => {
    return SetupsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
SetupsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SetupsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
SetupsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SetupsController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
const SetupsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SetupsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
SetupsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SetupsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\SetupsController::__invoke
* @see app/Http/Controllers/Setups/SetupsController.php:20
* @route '/settings/setups'
*/
SetupsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SetupsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SetupsController.form = SetupsControllerForm

export default SetupsController