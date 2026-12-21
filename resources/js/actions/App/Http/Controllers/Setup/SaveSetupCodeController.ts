import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SaveSetupCodeController::__invoke
* @route '/setup/code'
*/
const SaveSetupCodeController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupCodeController.url(options),
    method: 'post',
})

SaveSetupCodeController.definition = {
    methods: ["post"],
    url: '/setup/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\SaveSetupCodeController::__invoke
* @route '/setup/code'
*/
SaveSetupCodeController.url = (options?: RouteQueryOptions) => {
    return SaveSetupCodeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SaveSetupCodeController::__invoke
* @route '/setup/code'
*/
SaveSetupCodeController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupCodeController.url(options),
    method: 'post',
})

export default SaveSetupCodeController