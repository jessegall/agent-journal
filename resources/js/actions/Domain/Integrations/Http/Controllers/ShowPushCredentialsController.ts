import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowPushCredentialsController::__invoke
* @route '/integrations/publications/credentials'
*/
const ShowPushCredentialsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowPushCredentialsController.url(options),
    method: 'post',
})

ShowPushCredentialsController.definition = {
    methods: ["post"],
    url: '/integrations/publications/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowPushCredentialsController::__invoke
* @route '/integrations/publications/credentials'
*/
ShowPushCredentialsController.url = (options?: RouteQueryOptions) => {
    return ShowPushCredentialsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowPushCredentialsController::__invoke
* @route '/integrations/publications/credentials'
*/
ShowPushCredentialsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowPushCredentialsController.url(options),
    method: 'post',
})

export default ShowPushCredentialsController