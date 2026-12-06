import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
const FactoryResetController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FactoryResetController.url(options),
    method: 'post',
})

FactoryResetController.definition = {
    methods: ["post"],
    url: '/settings/factory-reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
FactoryResetController.url = (options?: RouteQueryOptions) => {
    return FactoryResetController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
FactoryResetController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FactoryResetController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
const FactoryResetControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: FactoryResetController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\FactoryResetController::__invoke
* @see app/Http/Controllers/FactoryResetController.php:21
* @route '/settings/factory-reset'
*/
FactoryResetControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: FactoryResetController.url(options),
    method: 'post',
})

FactoryResetController.form = FactoryResetControllerForm

export default FactoryResetController