import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowContextWindowController::__invoke
* @route '/terminal/sessions/context-window'
*/
const ShowContextWindowController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowContextWindowController.url(options),
    method: 'post',
})

ShowContextWindowController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/context-window',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowContextWindowController::__invoke
* @route '/terminal/sessions/context-window'
*/
ShowContextWindowController.url = (options?: RouteQueryOptions) => {
    return ShowContextWindowController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowContextWindowController::__invoke
* @route '/terminal/sessions/context-window'
*/
ShowContextWindowController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowContextWindowController.url(options),
    method: 'post',
})

export default ShowContextWindowController