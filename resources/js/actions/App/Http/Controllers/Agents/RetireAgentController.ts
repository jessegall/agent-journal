import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
const RetireAgentController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetireAgentController.url(options),
    method: 'post',
})

RetireAgentController.definition = {
    methods: ["post"],
    url: '/agents/retire',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
RetireAgentController.url = (options?: RouteQueryOptions) => {
    return RetireAgentController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
RetireAgentController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetireAgentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
const RetireAgentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetireAgentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
RetireAgentControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetireAgentController.url(options),
    method: 'post',
})

RetireAgentController.form = RetireAgentControllerForm

export default RetireAgentController