import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\AskDemoTicketController::__invoke
* @route '/demos/{slug}/ticket'
*/
const AskDemoTicketController = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskDemoTicketController.url(args, options),
    method: 'post',
})

AskDemoTicketController.definition = {
    methods: ["post"],
    url: '/demos/{slug}/ticket',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\AskDemoTicketController::__invoke
* @route '/demos/{slug}/ticket'
*/
AskDemoTicketController.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AskDemoTicketController.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\AskDemoTicketController::__invoke
* @route '/demos/{slug}/ticket'
*/
AskDemoTicketController.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskDemoTicketController.url(args, options),
    method: 'post',
})

export default AskDemoTicketController