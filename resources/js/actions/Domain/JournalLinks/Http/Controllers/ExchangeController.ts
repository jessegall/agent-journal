import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\ExchangeController::__invoke
* @route '/journal-links/{link}/exchange'
*/
const ExchangeController = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ExchangeController.url(args, options),
    method: 'post',
})

ExchangeController.definition = {
    methods: ["post"],
    url: '/journal-links/{link}/exchange',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\ExchangeController::__invoke
* @route '/journal-links/{link}/exchange'
*/
ExchangeController.url = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { link: args }
    }

    if (Array.isArray(args)) {
        args = {
            link: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        link: args.link,
    }

    return ExchangeController.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\ExchangeController::__invoke
* @route '/journal-links/{link}/exchange'
*/
ExchangeController.post = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ExchangeController.url(args, options),
    method: 'post',
})

export default ExchangeController