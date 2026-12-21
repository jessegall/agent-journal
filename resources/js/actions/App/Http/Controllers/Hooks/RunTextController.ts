import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\RunTextController::__invoke
* @route '/run-texts'
*/
const RunTextController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RunTextController.url(options),
    method: 'post',
})

RunTextController.definition = {
    methods: ["post"],
    url: '/run-texts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\RunTextController::__invoke
* @route '/run-texts'
*/
RunTextController.url = (options?: RouteQueryOptions) => {
    return RunTextController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\RunTextController::__invoke
* @route '/run-texts'
*/
RunTextController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RunTextController.url(options),
    method: 'post',
})

export default RunTextController