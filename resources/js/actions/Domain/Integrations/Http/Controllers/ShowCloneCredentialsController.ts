import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowCloneCredentialsController::__invoke
* @route '/integrations/imports/credentials'
*/
const ShowCloneCredentialsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowCloneCredentialsController.url(options),
    method: 'post',
})

ShowCloneCredentialsController.definition = {
    methods: ["post"],
    url: '/integrations/imports/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowCloneCredentialsController::__invoke
* @route '/integrations/imports/credentials'
*/
ShowCloneCredentialsController.url = (options?: RouteQueryOptions) => {
    return ShowCloneCredentialsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowCloneCredentialsController::__invoke
* @route '/integrations/imports/credentials'
*/
ShowCloneCredentialsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowCloneCredentialsController.url(options),
    method: 'post',
})

export default ShowCloneCredentialsController