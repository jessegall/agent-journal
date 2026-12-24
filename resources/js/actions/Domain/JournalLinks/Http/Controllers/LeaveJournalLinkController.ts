import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\LeaveJournalLinkController::__invoke
* @route '/journal-links/{link}/leave'
*/
const LeaveJournalLinkController = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LeaveJournalLinkController.url(args, options),
    method: 'post',
})

LeaveJournalLinkController.definition = {
    methods: ["post"],
    url: '/journal-links/{link}/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\LeaveJournalLinkController::__invoke
* @route '/journal-links/{link}/leave'
*/
LeaveJournalLinkController.url = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return LeaveJournalLinkController.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\LeaveJournalLinkController::__invoke
* @route '/journal-links/{link}/leave'
*/
LeaveJournalLinkController.post = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LeaveJournalLinkController.url(args, options),
    method: 'post',
})

export default LeaveJournalLinkController