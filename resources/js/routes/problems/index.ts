import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
export const change = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: change.url(options),
    method: 'post',
})

change.definition = {
    methods: ["post"],
    url: '/problems/action',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
change.url = (options?: RouteQueryOptions) => {
    return change.definition.url + queryParams(options)
}

/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
change.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: change.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
const changeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: change.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\ChangeProblemController::__invoke
* @see domain/Problems/src/Http/Controllers/ChangeProblemController.php:20
* @route '/problems/action'
*/
changeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: change.url(options),
    method: 'post',
})

change.form = changeForm

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
export const help = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: help.url(options),
    method: 'post',
})

help.definition = {
    methods: ["post"],
    url: '/problems/help',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
help.url = (options?: RouteQueryOptions) => {
    return help.definition.url + queryParams(options)
}

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
help.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: help.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
const helpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: help.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
helpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: help.url(options),
    method: 'post',
})

help.form = helpForm

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
export const browserErrors = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: browserErrors.url(options),
    method: 'post',
})

browserErrors.definition = {
    methods: ["post"],
    url: '/problems/browser-errors',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
browserErrors.url = (options?: RouteQueryOptions) => {
    return browserErrors.definition.url + queryParams(options)
}

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
browserErrors.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: browserErrors.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
const browserErrorsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: browserErrors.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
browserErrorsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: browserErrors.url(options),
    method: 'post',
})

browserErrors.form = browserErrorsForm

const problems = {
    change: Object.assign(change, change),
    help: Object.assign(help, help),
    browserErrors: Object.assign(browserErrors, browserErrors),
}

export default problems