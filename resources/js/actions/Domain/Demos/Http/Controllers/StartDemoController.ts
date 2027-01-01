import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\StartDemoController::__invoke
* @route '/demos/{slug}/start'
*/
const StartDemoController = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartDemoController.url(args, options),
    method: 'post',
})

StartDemoController.definition = {
    methods: ["post"],
    url: '/demos/{slug}/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\StartDemoController::__invoke
* @route '/demos/{slug}/start'
*/
StartDemoController.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StartDemoController.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\StartDemoController::__invoke
* @route '/demos/{slug}/start'
*/
StartDemoController.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartDemoController.url(args, options),
    method: 'post',
})

export default StartDemoController