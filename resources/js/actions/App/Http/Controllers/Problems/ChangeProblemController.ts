import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Problems\ChangeProblemController::__invoke
* @see app/Http/Controllers/Problems/ChangeProblemController.php:20
* @route '/problems/action'
*/
const ChangeProblemController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeProblemController.url(options),
    method: 'post',
})

ChangeProblemController.definition = {
    methods: ["post"],
    url: '/problems/action',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Problems\ChangeProblemController::__invoke
* @see app/Http/Controllers/Problems/ChangeProblemController.php:20
* @route '/problems/action'
*/
ChangeProblemController.url = (options?: RouteQueryOptions) => {
    return ChangeProblemController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Problems\ChangeProblemController::__invoke
* @see app/Http/Controllers/Problems/ChangeProblemController.php:20
* @route '/problems/action'
*/
ChangeProblemController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeProblemController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\ChangeProblemController::__invoke
* @see app/Http/Controllers/Problems/ChangeProblemController.php:20
* @route '/problems/action'
*/
const ChangeProblemControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeProblemController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\ChangeProblemController::__invoke
* @see app/Http/Controllers/Problems/ChangeProblemController.php:20
* @route '/problems/action'
*/
ChangeProblemControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeProblemController.url(options),
    method: 'post',
})

ChangeProblemController.form = ChangeProblemControllerForm

export default ChangeProblemController