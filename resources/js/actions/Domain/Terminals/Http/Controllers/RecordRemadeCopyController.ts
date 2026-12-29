import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\RecordRemadeCopyController::__invoke
* @route '/terminal/sessions/copy'
*/
const RecordRemadeCopyController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordRemadeCopyController.url(options),
    method: 'post',
})

RecordRemadeCopyController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/copy',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\RecordRemadeCopyController::__invoke
* @route '/terminal/sessions/copy'
*/
RecordRemadeCopyController.url = (options?: RouteQueryOptions) => {
    return RecordRemadeCopyController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\RecordRemadeCopyController::__invoke
* @route '/terminal/sessions/copy'
*/
RecordRemadeCopyController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordRemadeCopyController.url(options),
    method: 'post',
})

export default RecordRemadeCopyController