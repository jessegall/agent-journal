# An image is built only when what goes into it changed

- An agent's image is made by `App\Drivers\AgentImageBuilder` from the files every driver shares and the files of its
  provider. Its build folder is named after what those files hold, so the same files give the same image and nothing is
  built twice. No image is saved in the project or archived.
- The journal's own images hold only what `.dockerignore` names, each file and folder in full and never by a pattern. A
  new folder the running journal reads is added there; tests, tools and documents never are.
- What an installation never uses has `export-ignore` in `.gitattributes`, so GitHub leaves it out of the release the
  installer and the update download.
- Docker decides what is built again and which container is replaced; no script compares files for it.
- Every image is built on the user's own machine from source they can read; no image comes from a registry of ours.
- Change what goes into an image in those files, never in a running container: the next turn of an agent starts on the
  new image.
