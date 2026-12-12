# An image is built only when what goes into it changed

- An agent's image is made by `App\Drivers\AgentImageBuilder` from the files every program shares and the files of its
  provider. Its build folder is named after what those files hold, so the same files give the same image and nothing is
  built twice. No image is saved in the project or archived.
- Change what goes into an image in those files, never in a running container: the next turn of an agent starts on the
  new image.
