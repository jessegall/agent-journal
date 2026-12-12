import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:36
* @route '/setup/folder'
*/
const ConnectFolderSetupController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectFolderSetupController.url(options),
    method: 'post',
})

ConnectFolderSetupController.definition = {
    methods: ["post"],
    url: '/setup/folder',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:36
* @route '/setup/folder'
*/
ConnectFolderSetupController.url = (options?: RouteQueryOptions) => {
    return ConnectFolderSetupController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:36
* @route '/setup/folder'
*/
ConnectFolderSetupController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectFolderSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:36
* @route '/setup/folder'
*/
const ConnectFolderSetupControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectFolderSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:36
* @route '/setup/folder'
*/
ConnectFolderSetupControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectFolderSetupController.url(options),
    method: 'post',
})

ConnectFolderSetupController.form = ConnectFolderSetupControllerForm

export default ConnectFolderSetupController