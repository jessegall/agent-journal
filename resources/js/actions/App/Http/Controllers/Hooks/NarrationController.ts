import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
const NarrationController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: NarrationController.url(options),
    method: 'post',
})

NarrationController.definition = {
    methods: ["post"],
    url: '/hooks/journal/agent-narrated',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
NarrationController.url = (options?: RouteQueryOptions) => {
    return NarrationController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
NarrationController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: NarrationController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
const NarrationControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: NarrationController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\NarrationController::__invoke
* @see app/Http/Controllers/Hooks/NarrationController.php:22
* @route '/hooks/journal/agent-narrated'
*/
NarrationControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: NarrationController.url(options),
    method: 'post',
})

NarrationController.form = NarrationControllerForm

export default NarrationController