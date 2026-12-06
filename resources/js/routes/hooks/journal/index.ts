import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
export const agentNarrated = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: agentNarrated.url(options),
    method: 'post',
})

agentNarrated.definition = {
    methods: ["post"],
    url: '/hooks/journal/agent-narrated',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
agentNarrated.url = (options?: RouteQueryOptions) => {
    return agentNarrated.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
agentNarrated.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: agentNarrated.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
const agentNarratedForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: agentNarrated.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
agentNarratedForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: agentNarrated.url(options),
    method: 'post',
})

agentNarrated.form = agentNarratedForm

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
export const terminalWake = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: terminalWake.url(options),
    method: 'post',
})

terminalWake.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
terminalWake.url = (options?: RouteQueryOptions) => {
    return terminalWake.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
terminalWake.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: terminalWake.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
const terminalWakeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: terminalWake.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\TerminalWakeController::__invoke
* @see app/Http/Controllers/Hooks/TerminalWakeController.php:12
* @route '/hooks/journal/terminal-wake'
*/
terminalWakeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: terminalWake.url(options),
    method: 'post',
})

terminalWake.form = terminalWakeForm

const journal = {
    agentNarrated: Object.assign(agentNarrated, agentNarrated),
    terminalWake: Object.assign(terminalWake, terminalWake),
}

export default journal