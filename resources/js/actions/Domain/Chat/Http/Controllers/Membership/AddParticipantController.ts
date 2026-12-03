import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
const AddParticipantController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddParticipantController.url(options),
    method: 'post',
})

AddParticipantController.definition = {
    methods: ["post"],
    url: '/chat/chats/members',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
AddParticipantController.url = (options?: RouteQueryOptions) => {
    return AddParticipantController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
AddParticipantController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddParticipantController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
const AddParticipantControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AddParticipantController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
AddParticipantControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AddParticipantController.url(options),
    method: 'post',
})

AddParticipantController.form = AddParticipantControllerForm

export default AddParticipantController