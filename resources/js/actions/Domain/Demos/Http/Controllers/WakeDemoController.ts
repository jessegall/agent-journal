import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\WakeDemoController::__invoke
* @route '/demos/{slug}/wake'
*/
const WakeDemoController = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeDemoController.url(args, options),
    method: 'post',
})

WakeDemoController.definition = {
    methods: ["post"],
    url: '/demos/{slug}/wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\WakeDemoController::__invoke
* @route '/demos/{slug}/wake'
*/
WakeDemoController.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return WakeDemoController.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\WakeDemoController::__invoke
* @route '/demos/{slug}/wake'
*/
WakeDemoController.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeDemoController.url(args, options),
    method: 'post',
})

export default WakeDemoController