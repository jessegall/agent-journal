import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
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
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
ChangeProblemController.url = (options?: RouteQueryOptions) => {
    return ChangeProblemController.definition.url + queryParams(options)
}

/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
ChangeProblemController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeProblemController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
const ChangeProblemControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeProblemController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
ChangeProblemControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeProblemController.url(options),
    method: 'post',
})

ChangeProblemController.form = ChangeProblemControllerForm

export default ChangeProblemController