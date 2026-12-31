import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\RecordBusyTurnController::__invoke
* @route '/terminal/sessions/busy-turn'
*/
const RecordBusyTurnController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordBusyTurnController.url(options),
    method: 'post',
})

RecordBusyTurnController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/busy-turn',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\RecordBusyTurnController::__invoke
* @route '/terminal/sessions/busy-turn'
*/
RecordBusyTurnController.url = (options?: RouteQueryOptions) => {
    return RecordBusyTurnController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\RecordBusyTurnController::__invoke
* @route '/terminal/sessions/busy-turn'
*/
RecordBusyTurnController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordBusyTurnController.url(options),
    method: 'post',
})

export default RecordBusyTurnController