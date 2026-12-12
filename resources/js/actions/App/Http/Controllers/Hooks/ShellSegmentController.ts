import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
const ShellSegmentController = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellSegmentController.url(args, options),
    method: 'post',
})

ShellSegmentController.definition = {
    methods: ["post"],
    url: '/shell-segments/{segment}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
ShellSegmentController.url = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { segment: args }
    }

    if (Array.isArray(args)) {
        args = {
            segment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        segment: args.segment,
    }

    return ShellSegmentController.definition.url
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
ShellSegmentController.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellSegmentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
const ShellSegmentControllerForm = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShellSegmentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see Http/Controllers/Hooks/ShellSegmentController.php:26
* @route '/shell-segments/{segment}'
*/
ShellSegmentControllerForm.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShellSegmentController.url(args, options),
    method: 'post',
})

ShellSegmentController.form = ShellSegmentControllerForm

export default ShellSegmentController