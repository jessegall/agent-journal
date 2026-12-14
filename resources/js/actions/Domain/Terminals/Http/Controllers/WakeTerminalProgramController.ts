import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalProgramController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
const WakeTerminalProgramController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeTerminalProgramController.url(options),
    method: 'post',
})

WakeTerminalProgramController.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalProgramController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
WakeTerminalProgramController.url = (options?: RouteQueryOptions) => {
    return WakeTerminalProgramController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalProgramController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
WakeTerminalProgramController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeTerminalProgramController.url(options),
    method: 'post',
})

export default WakeTerminalProgramController