import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
const WakeTerminalDriverController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeTerminalDriverController.url(options),
    method: 'post',
})

WakeTerminalDriverController.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
WakeTerminalDriverController.url = (options?: RouteQueryOptions) => {
    return WakeTerminalDriverController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
WakeTerminalDriverController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeTerminalDriverController.url(options),
    method: 'post',
})

export default WakeTerminalDriverController