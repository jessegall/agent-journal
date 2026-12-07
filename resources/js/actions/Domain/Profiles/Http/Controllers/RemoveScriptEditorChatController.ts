import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
const RemoveScriptEditorChatController = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveScriptEditorChatController.url(args, options),
    method: 'post',
})

RemoveScriptEditorChatController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/chat/{placement}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
RemoveScriptEditorChatController.url = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            profile: args[0],
            placement: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
        placement: args.placement,
    }

    return RemoveScriptEditorChatController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{placement}', parsedArgs.placement.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
RemoveScriptEditorChatController.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveScriptEditorChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
const RemoveScriptEditorChatControllerForm = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveScriptEditorChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
RemoveScriptEditorChatControllerForm.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveScriptEditorChatController.url(args, options),
    method: 'post',
})

RemoveScriptEditorChatController.form = RemoveScriptEditorChatControllerForm

export default RemoveScriptEditorChatController