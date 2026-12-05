import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Problems\RequestAboutProblemController::__invoke
* @see Http/Controllers/Problems/RequestAboutProblemController.php:20
* @route '/problems/help'
*/
const RequestAboutProblemController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestAboutProblemController.url(options),
    method: 'post',
})

RequestAboutProblemController.definition = {
    methods: ["post"],
    url: '/problems/help',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Problems\RequestAboutProblemController::__invoke
* @see Http/Controllers/Problems/RequestAboutProblemController.php:20
* @route '/problems/help'
*/
RequestAboutProblemController.url = (options?: RouteQueryOptions) => {
    return RequestAboutProblemController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Problems\RequestAboutProblemController::__invoke
* @see Http/Controllers/Problems/RequestAboutProblemController.php:20
* @route '/problems/help'
*/
RequestAboutProblemController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestAboutProblemController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\RequestAboutProblemController::__invoke
* @see Http/Controllers/Problems/RequestAboutProblemController.php:20
* @route '/problems/help'
*/
const RequestAboutProblemControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestAboutProblemController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\RequestAboutProblemController::__invoke
* @see Http/Controllers/Problems/RequestAboutProblemController.php:20
* @route '/problems/help'
*/
RequestAboutProblemControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestAboutProblemController.url(options),
    method: 'post',
})

RequestAboutProblemController.form = RequestAboutProblemControllerForm

export default RequestAboutProblemController