import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\NoteOwnFlagsController::__invoke
* @route '/terminal/sessions/flags'
*/
const NoteOwnFlagsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: NoteOwnFlagsController.url(options),
    method: 'post',
})

NoteOwnFlagsController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/flags',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\NoteOwnFlagsController::__invoke
* @route '/terminal/sessions/flags'
*/
NoteOwnFlagsController.url = (options?: RouteQueryOptions) => {
    return NoteOwnFlagsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\NoteOwnFlagsController::__invoke
* @route '/terminal/sessions/flags'
*/
NoteOwnFlagsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: NoteOwnFlagsController.url(options),
    method: 'post',
})

export default NoteOwnFlagsController