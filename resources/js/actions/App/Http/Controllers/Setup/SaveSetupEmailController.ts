import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @route '/setup/email'
*/
const SaveSetupEmailController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupEmailController.url(options),
    method: 'post',
})

SaveSetupEmailController.definition = {
    methods: ["post"],
    url: '/setup/email',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @route '/setup/email'
*/
SaveSetupEmailController.url = (options?: RouteQueryOptions) => {
    return SaveSetupEmailController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @route '/setup/email'
*/
SaveSetupEmailController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupEmailController.url(options),
    method: 'post',
})

export default SaveSetupEmailController