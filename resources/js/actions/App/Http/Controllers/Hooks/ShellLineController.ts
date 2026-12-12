import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
const ShellLineController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellLineController.url(options),
    method: 'post',
})

ShellLineController.definition = {
    methods: ["post"],
    url: '/shell-lines',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
ShellLineController.url = (options?: RouteQueryOptions) => {
    return ShellLineController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
ShellLineController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellLineController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
const ShellLineControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShellLineController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
ShellLineControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShellLineController.url(options),
    method: 'post',
})

ShellLineController.form = ShellLineControllerForm

export default ShellLineController