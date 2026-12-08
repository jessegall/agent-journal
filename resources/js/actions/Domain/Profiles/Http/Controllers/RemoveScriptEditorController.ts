import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
const RemoveScriptEditorController = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveScriptEditorController.url(args, options),
    method: 'post',
})

RemoveScriptEditorController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/chat/{placement}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
RemoveScriptEditorController.url = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions) => {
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

    return RemoveScriptEditorController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{placement}', parsedArgs.placement.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
RemoveScriptEditorController.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveScriptEditorController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
const RemoveScriptEditorControllerForm = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveScriptEditorController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\RemoveScriptEditorController::__invoke
* @see domain/Profiles/src/Http/Controllers/RemoveScriptEditorController.php:17
* @route '/scripts/{profile}/chat/{placement}/remove'
*/
RemoveScriptEditorControllerForm.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveScriptEditorController.url(args, options),
    method: 'post',
})

RemoveScriptEditorController.form = RemoveScriptEditorControllerForm

export default RemoveScriptEditorController