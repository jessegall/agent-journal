import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
const SetupPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SetupPageController.url(options),
    method: 'get',
})

SetupPageController.definition = {
    methods: ["get","head"],
    url: '/setup',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
SetupPageController.url = (options?: RouteQueryOptions) => {
    return SetupPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
SetupPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SetupPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setup\SetupPageController::__invoke
* @see Http/Controllers/Setup/SetupPageController.php:21
* @route '/setup'
*/
SetupPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SetupPageController.url(options),
    method: 'head',
})

export default SetupPageController