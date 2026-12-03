import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:28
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
* @see app/Http/Controllers/Hooks/NarrationController.php:28
* @route '/hooks/journal/agent-narrated'
*/
agentNarrated.url = (options?: RouteQueryOptions) => {
    return agentNarrated.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:28
* @route '/hooks/journal/agent-narrated'
*/
agentNarrated.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: agentNarrated.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:28
* @route '/hooks/journal/agent-narrated'
*/
const agentNarratedForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: agentNarrated.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:28
* @route '/hooks/journal/agent-narrated'
*/
agentNarratedForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: agentNarrated.url(options),
    method: 'post',
})

agentNarrated.form = agentNarratedForm

const journal = {
    agentNarrated: Object.assign(agentNarrated, agentNarrated),
}

export default journal