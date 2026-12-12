import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/StartTerminalSessionController.php:29
* @route '/terminal/sessions'
*/
const StartTerminalSessionController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartTerminalSessionController.url(options),
    method: 'post',
})

StartTerminalSessionController.definition = {
    methods: ["post"],
    url: '/terminal/sessions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/StartTerminalSessionController.php:29
* @route '/terminal/sessions'
*/
StartTerminalSessionController.url = (options?: RouteQueryOptions) => {
    return StartTerminalSessionController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/StartTerminalSessionController.php:29
* @route '/terminal/sessions'
*/
StartTerminalSessionController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartTerminalSessionController.url(options),
    method: 'post',
})

export default StartTerminalSessionController