import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\DockController::__invoke
* @see domain/Chat/src/Http/Controllers/DockController.php:30
* @route '/chat/dock'
*/
const DockController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DockController.url(options),
    method: 'post',
})

DockController.definition = {
    methods: ["post"],
    url: '/chat/dock',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\DockController::__invoke
* @see domain/Chat/src/Http/Controllers/DockController.php:30
* @route '/chat/dock'
*/
DockController.url = (options?: RouteQueryOptions) => {
    return DockController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\DockController::__invoke
* @see domain/Chat/src/Http/Controllers/DockController.php:30
* @route '/chat/dock'
*/
DockController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DockController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\DockController::__invoke
* @see domain/Chat/src/Http/Controllers/DockController.php:30
* @route '/chat/dock'
*/
const DockControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DockController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\DockController::__invoke
* @see domain/Chat/src/Http/Controllers/DockController.php:30
* @route '/chat/dock'
*/
DockControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DockController.url(options),
    method: 'post',
})

DockController.form = DockControllerForm

export default DockController