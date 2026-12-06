import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
const TerminalWakeController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TerminalWakeController.url(options),
    method: 'post',
})

TerminalWakeController.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
TerminalWakeController.url = (options?: RouteQueryOptions) => {
    return TerminalWakeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
TerminalWakeController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TerminalWakeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
const TerminalWakeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TerminalWakeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
TerminalWakeControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TerminalWakeController.url(options),
    method: 'post',
})

TerminalWakeController.form = TerminalWakeControllerForm

export default TerminalWakeController