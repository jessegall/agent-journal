import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see app/Http/Controllers/Hooks/ShellLineController.php:23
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
* @see app/Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
ShellLineController.url = (options?: RouteQueryOptions) => {
    return ShellLineController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellLineController::__invoke
* @see app/Http/Controllers/Hooks/ShellLineController.php:23
* @route '/shell-lines'
*/
ShellLineController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellLineController.url(options),
    method: 'post',
})

export default ShellLineController