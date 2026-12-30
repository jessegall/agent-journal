import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\LeaveWaitingChatPageController::__invoke
* @route '/waiting-chat-page/leave'
*/
const LeaveWaitingChatPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LeaveWaitingChatPageController.url(options),
    method: 'post',
})

LeaveWaitingChatPageController.definition = {
    methods: ["post"],
    url: '/waiting-chat-page/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\LeaveWaitingChatPageController::__invoke
* @route '/waiting-chat-page/leave'
*/
LeaveWaitingChatPageController.url = (options?: RouteQueryOptions) => {
    return LeaveWaitingChatPageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\LeaveWaitingChatPageController::__invoke
* @route '/waiting-chat-page/leave'
*/
LeaveWaitingChatPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LeaveWaitingChatPageController.url(options),
    method: 'post',
})

export default LeaveWaitingChatPageController