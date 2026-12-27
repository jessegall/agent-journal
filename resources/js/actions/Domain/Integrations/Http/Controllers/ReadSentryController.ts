import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ReadSentryController::__invoke
* @route '/integrations/sentry/read'
*/
const ReadSentryController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadSentryController.url(options),
    method: 'post',
})

ReadSentryController.definition = {
    methods: ["post"],
    url: '/integrations/sentry/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ReadSentryController::__invoke
* @route '/integrations/sentry/read'
*/
ReadSentryController.url = (options?: RouteQueryOptions) => {
    return ReadSentryController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ReadSentryController::__invoke
* @route '/integrations/sentry/read'
*/
ReadSentryController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadSentryController.url(options),
    method: 'post',
})

export default ReadSentryController