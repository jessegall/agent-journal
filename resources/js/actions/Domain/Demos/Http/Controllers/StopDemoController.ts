import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\StopDemoController::__invoke
* @route '/demos/{slug}/stop'
*/
const StopDemoController = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopDemoController.url(args, options),
    method: 'post',
})

StopDemoController.definition = {
    methods: ["post"],
    url: '/demos/{slug}/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\StopDemoController::__invoke
* @route '/demos/{slug}/stop'
*/
StopDemoController.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return StopDemoController.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\StopDemoController::__invoke
* @route '/demos/{slug}/stop'
*/
StopDemoController.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopDemoController.url(args, options),
    method: 'post',
})

export default StopDemoController