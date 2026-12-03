import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
const SettingsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController.url(options),
    method: 'get',
})

SettingsController.definition = {
    methods: ["get","head"],
    url: '/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
SettingsController.url = (options?: RouteQueryOptions) => {
    return SettingsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
SettingsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
SettingsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
const SettingsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
SettingsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
SettingsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsController.form = SettingsControllerForm

export default SettingsController