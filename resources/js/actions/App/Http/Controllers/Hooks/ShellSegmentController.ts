import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\ShellSegmentController::__invoke
* @see app/Http/Controllers/Hooks/ShellSegmentController.php:30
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
* @see app/Http/Controllers/Hooks/ShellSegmentController.php:30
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
* @see app/Http/Controllers/Hooks/ShellSegmentController.php:30
* @route '/shell-segments/{segment}'
*/
ShellSegmentController.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellSegmentController.url(args, options),
    method: 'post',
})

export default ShellSegmentController