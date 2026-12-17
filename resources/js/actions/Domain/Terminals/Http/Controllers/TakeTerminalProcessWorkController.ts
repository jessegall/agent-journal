import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/terminal-processes'
*/
const TakeTerminalProcessWorkController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeTerminalProcessWorkController.url(options),
    method: 'post',
})

TakeTerminalProcessWorkController.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-processes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/terminal-processes'
*/
TakeTerminalProcessWorkController.url = (options?: RouteQueryOptions) => {
    return TakeTerminalProcessWorkController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/terminal-processes'
*/
TakeTerminalProcessWorkController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeTerminalProcessWorkController.url(options),
    method: 'post',
})

export default TakeTerminalProcessWorkController