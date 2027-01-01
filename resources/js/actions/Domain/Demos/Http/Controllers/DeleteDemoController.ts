import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\DeleteDemoController::__invoke
* @route '/demos/{slug}'
*/
const DeleteDemoController = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DeleteDemoController.url(args, options),
    method: 'delete',
})

DeleteDemoController.definition = {
    methods: ["delete"],
    url: '/demos/{slug}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Demos\Http\Controllers\DeleteDemoController::__invoke
* @route '/demos/{slug}'
*/
DeleteDemoController.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DeleteDemoController.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\DeleteDemoController::__invoke
* @route '/demos/{slug}'
*/
DeleteDemoController.delete = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DeleteDemoController.url(args, options),
    method: 'delete',
})

export default DeleteDemoController