import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Problems\AskAboutProblemController::__invoke
* @see app/Http/Controllers/Problems/AskAboutProblemController.php:20
* @route '/problems/help'
*/
const AskAboutProblemController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskAboutProblemController.url(options),
    method: 'post',
})

AskAboutProblemController.definition = {
    methods: ["post"],
    url: '/problems/help',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Problems\AskAboutProblemController::__invoke
* @see app/Http/Controllers/Problems/AskAboutProblemController.php:20
* @route '/problems/help'
*/
AskAboutProblemController.url = (options?: RouteQueryOptions) => {
    return AskAboutProblemController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Problems\AskAboutProblemController::__invoke
* @see app/Http/Controllers/Problems/AskAboutProblemController.php:20
* @route '/problems/help'
*/
AskAboutProblemController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskAboutProblemController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\AskAboutProblemController::__invoke
* @see app/Http/Controllers/Problems/AskAboutProblemController.php:20
* @route '/problems/help'
*/
const AskAboutProblemControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AskAboutProblemController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\AskAboutProblemController::__invoke
* @see app/Http/Controllers/Problems/AskAboutProblemController.php:20
* @route '/problems/help'
*/
AskAboutProblemControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AskAboutProblemController.url(options),
    method: 'post',
})

AskAboutProblemController.form = AskAboutProblemControllerForm

export default AskAboutProblemController