import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
const RemoveParticipantController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveParticipantController.url(options),
    method: 'post',
})

RemoveParticipantController.definition = {
    methods: ["post"],
    url: '/chat/chats/members/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
RemoveParticipantController.url = (options?: RouteQueryOptions) => {
    return RemoveParticipantController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
RemoveParticipantController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveParticipantController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
const RemoveParticipantControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveParticipantController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
RemoveParticipantControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveParticipantController.url(options),
    method: 'post',
})

RemoveParticipantController.form = RemoveParticipantControllerForm

export default RemoveParticipantController