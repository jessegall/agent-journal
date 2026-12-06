import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
const ConnectProjectFolderController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectProjectFolderController.url(options),
    method: 'post',
})

ConnectProjectFolderController.definition = {
    methods: ["post"],
    url: '/connections/projects/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
ConnectProjectFolderController.url = (options?: RouteQueryOptions) => {
    return ConnectProjectFolderController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
ConnectProjectFolderController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectProjectFolderController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
const ConnectProjectFolderControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectProjectFolderController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
ConnectProjectFolderControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectProjectFolderController.url(options),
    method: 'post',
})

ConnectProjectFolderController.form = ConnectProjectFolderControllerForm

export default ConnectProjectFolderController