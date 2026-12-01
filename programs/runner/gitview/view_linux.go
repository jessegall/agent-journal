//go:build linux

package gitview

import (
	"context"
	"errors"
	"io"
	"os"
	"path/filepath"
	"sort"
	"strings"
	"sync"
	"syscall"

	"github.com/hanwen/go-fuse/v2/fs"
	"github.com/hanwen/go-fuse/v2/fuse"
)

// Serve mounts the view at the folder the checkout's backlink names and serves it until the server is unmounted.
// Every mutation the view does not know is refused: links and symbolic links, attribute changes, deletions outside
// the checkout's own files and staging, and renames across folders. The daemon's root mounts it directly, as the
// daemon images hold no fusermount, and the writer's own user, another than the server's, may use it.
func Serve(mountPoint string, view View) (*fuse.Server, error) {
	served := &servedView{view: view}
	return fs.Mount(mountPoint, &recordFolder{served: served}, &fs.Options{
		MountOptions: fuse.MountOptions{
			FsName: "journal-gitview", Name: "gitview", DisableXAttrs: true, AllowOther: true, DirectMount: true,
		},
	})
}

// servedView is the view while it is mounted, with the one branch lock it may hold.
type servedView struct {
	view View

	mutex sync.Mutex
	lock  *heldLock
}

// heldLock is the assigned branch's lock while a writer's Git holds it: the tip it sampled and what was written.
type heldLock struct {
	branch   BranchLock
	contents []byte
}

// ---- the checkout's record: HEAD, commondir, gitdir, index and its own files ----

type recordFolder struct {
	fs.Inode
	served *servedView
}

func (folder *recordFolder) OnAdd(ctx context.Context) {
	view := folder.served.view
	add := func(name string, node fs.InodeEmbedder, mode uint32) {
		folder.AddChild(name, folder.NewPersistentInode(ctx, node, fs.StableAttr{Mode: mode}), false)
	}
	add("HEAD", &fixedFile{contents: view.head()}, fuse.S_IFREG)
	add("commondir", &fixedFile{contents: []byte("common\n")}, fuse.S_IFREG)
	add("gitdir", &fixedFile{contents: view.backlink()}, fuse.S_IFREG)
	add("common", &commonFolder{served: folder.served}, fuse.S_IFDIR)
}

func (folder *recordFolder) Lookup(ctx context.Context, name string, out *fuse.EntryOut) (*fs.Inode, syscall.Errno) {
	if child := folder.GetChild(name); child != nil {
		if file, isFixed := child.Operations().(*fixedFile); isFixed {
			fillAttributes(&out.Attr, int64(len(file.contents)), 0o444)
		} else {
			out.Attr.Mode = fuse.S_IFDIR | 0o755
		}
		return child, 0
	}
	view := folder.served.view
	switch {
	case name == "index":
		return folder.privateChild(ctx, view.indexPath(), false, out)
	case name == "index.lock":
		return folder.privateChild(ctx, view.indexPath()+".lock", true, out)
	case isCheckoutFile(name):
		return folder.privateChild(ctx, view.checkoutFilePath(name), true, out)
	}
	return nil, syscall.ENOENT
}

func (folder *recordFolder) privateChild(ctx context.Context, path string, writable bool, out *fuse.EntryOut) (*fs.Inode, syscall.Errno) {
	info, err := os.Stat(path)
	if err != nil {
		return nil, syscall.ENOENT
	}
	fillAttributes(&out.Attr, info.Size(), 0o644)
	return folder.NewInode(ctx, &privateFile{path: path, writable: writable}, fs.StableAttr{Mode: fuse.S_IFREG}), 0
}

func (folder *recordFolder) Readdir(ctx context.Context) (fs.DirStream, syscall.Errno) {
	view := folder.served.view
	names := []string{"HEAD", "commondir", "gitdir", "common"}
	for _, name := range append([]string{"index"}, checkoutFiles...) {
		if _, err := os.Stat(filepath.Join(view.StateFolder, name)); err == nil {
			names = append(names, name)
		}
	}
	return listOf(names, map[string]bool{"common": true}), 0
}

// Create makes the index's lock or one of the checkout's own files, both in the runner's private folder; the index
// lock is exclusive, as Git's own lock file is.
func (folder *recordFolder) Create(ctx context.Context, name string, flags uint32, mode uint32, out *fuse.EntryOut) (*fs.Inode, fs.FileHandle, uint32, syscall.Errno) {
	view := folder.served.view
	var path string
	switch {
	case name == "index.lock":
		path = view.indexPath() + ".lock"
	case isCheckoutFile(name):
		path = view.checkoutFilePath(name)
	default:
		return nil, nil, 0, syscall.EPERM
	}
	file, err := os.OpenFile(path, int(flags)|os.O_CREATE, 0o600)
	if err != nil {
		return nil, nil, 0, errnoOf(err)
	}
	fillAttributes(&out.Attr, 0, 0o644)
	node := folder.NewInode(ctx, &privateFile{path: path, writable: true}, fs.StableAttr{Mode: fuse.S_IFREG})
	return node, &osHandle{file: file}, 0, 0
}

// Rename publishes the index lock as the index, in one step; any other rename is refused.
func (folder *recordFolder) Rename(ctx context.Context, name string, newParent fs.InodeEmbedder, newName string, flags uint32) syscall.Errno {
	view := folder.served.view
	if newParent.EmbeddedInode() != &folder.Inode || name != "index.lock" || newName != "index" {
		return syscall.EPERM
	}
	return errnoOf(os.Rename(view.indexPath()+".lock", view.indexPath()))
}

// Unlink drops the index lock or one of the checkout's own files; nothing else.
func (folder *recordFolder) Unlink(ctx context.Context, name string) syscall.Errno {
	view := folder.served.view
	switch {
	case name == "index.lock":
		return errnoOf(os.Remove(view.indexPath() + ".lock"))
	case isCheckoutFile(name):
		return errnoOf(os.Remove(view.checkoutFilePath(name)))
	}
	return syscall.EPERM
}

// ---- the common folder: configuration, hooks, history and refs ----

type commonFolder struct {
	fs.Inode
	served *servedView
}

func (folder *commonFolder) OnAdd(ctx context.Context) {
	view := folder.served.view
	add := func(name string, node fs.InodeEmbedder, mode uint32) {
		folder.AddChild(name, folder.NewPersistentInode(ctx, node, fs.StableAttr{Mode: mode}), false)
	}
	add("config", &fixedFile{contents: []byte(view.Configuration)}, fuse.S_IFREG)
	add("HEAD", &fixedFile{contents: view.head()}, fuse.S_IFREG)
	add("hooks", &emptyFolder{}, fuse.S_IFDIR)
	add("info", &emptyFolder{}, fuse.S_IFDIR)
	add("objects", &objectFolder{served: folder.served, relative: ""}, fuse.S_IFDIR)
	add("refs", &refFolder{served: folder.served, prefix: "refs/"}, fuse.S_IFDIR)
}

// ---- objects: history read-only, new loose objects checked before they are published ----

type objectFolder struct {
	fs.Inode
	served   *servedView
	relative string
}

func (folder *objectFolder) realPath(name string) string {
	return filepath.Join(folder.served.view.Repository.GitDir, "objects", folder.relative, name)
}

func (folder *objectFolder) stagedPath(name string) string {
	return filepath.Join(folder.served.view.stagingFolder(), strings.ReplaceAll(folder.relative, "/", "-")+"-"+name)
}

func (folder *objectFolder) Lookup(ctx context.Context, name string, out *fuse.EntryOut) (*fs.Inode, syscall.Errno) {
	if strings.HasPrefix(name, "tmp_obj_") {
		info, err := os.Stat(folder.stagedPath(name))
		if err != nil {
			return nil, syscall.ENOENT
		}
		fillAttributes(&out.Attr, info.Size(), 0o444)
		return folder.NewInode(ctx, &stagedObject{path: folder.stagedPath(name)}, fs.StableAttr{Mode: fuse.S_IFREG}), 0
	}
	info, err := os.Lstat(folder.realPath(name))
	if err != nil {
		if folder.relative == "" && isFanOutName(name) {
			fillAttributes(&out.Attr, 0, 0o755)
			out.Attr.Mode = fuse.S_IFDIR | 0o755
			child := &objectFolder{served: folder.served, relative: name}
			return folder.NewInode(ctx, child, fs.StableAttr{Mode: fuse.S_IFDIR}), 0
		}
		return nil, syscall.ENOENT
	}
	if info.IsDir() {
		out.Attr.Mode = fuse.S_IFDIR | 0o755
		child := &objectFolder{served: folder.served, relative: filepath.Join(folder.relative, name)}
		return folder.NewInode(ctx, child, fs.StableAttr{Mode: fuse.S_IFDIR}), 0
	}
	if !info.Mode().IsRegular() {
		return nil, syscall.ENOENT
	}
	fillAttributes(&out.Attr, info.Size(), 0o444)
	return folder.NewInode(ctx, &historyFile{path: folder.realPath(name)}, fs.StableAttr{Mode: fuse.S_IFREG}), 0
}

func (folder *objectFolder) Readdir(ctx context.Context) (fs.DirStream, syscall.Errno) {
	entries, err := os.ReadDir(folder.realPath(""))
	if err != nil && !errors.Is(err, os.ErrNotExist) {
		return nil, errnoOf(err)
	}
	names := []string{}
	folders := map[string]bool{}
	for _, entry := range entries {
		if entry.IsDir() || entry.Type().IsRegular() {
			names = append(names, entry.Name())
			folders[entry.Name()] = entry.IsDir()
		}
	}
	return listOf(names, folders), 0
}

// Mkdir answers a fan-out folder of the objects as there: its loose objects are published by trusted Git, which
// makes the real folder itself.
func (folder *objectFolder) Mkdir(ctx context.Context, name string, mode uint32, out *fuse.EntryOut) (*fs.Inode, syscall.Errno) {
	if folder.relative != "" || !isFanOutName(name) {
		return nil, syscall.EPERM
	}
	out.Attr.Mode = fuse.S_IFDIR | 0o755
	return folder.NewInode(ctx, &objectFolder{served: folder.served, relative: name}, fs.StableAttr{Mode: fuse.S_IFDIR}), 0
}

// Create stages a new loose object Git writes under a temporary name, in the runner's private staging.
func (folder *objectFolder) Create(ctx context.Context, name string, flags uint32, mode uint32, out *fuse.EntryOut) (*fs.Inode, fs.FileHandle, uint32, syscall.Errno) {
	if !strings.HasPrefix(name, "tmp_obj_") || strings.Contains(name, "/") {
		return nil, nil, 0, syscall.EPERM
	}
	path := folder.stagedPath(name)
	file, err := os.OpenFile(path, os.O_CREATE|os.O_EXCL|os.O_RDWR, 0o600)
	if err != nil {
		return nil, nil, 0, errnoOf(err)
	}
	fillAttributes(&out.Attr, 0, 0o444)
	node := folder.NewInode(ctx, &stagedObject{path: path}, fs.StableAttr{Mode: fuse.S_IFREG})
	return node, &osHandle{file: file, mostBytes: folder.served.view.ObjectMostBytes}, 0, 0
}

// Link publishes a staged object under its id, as Git links its temporary file into place.
func (folder *objectFolder) Link(ctx context.Context, target fs.InodeEmbedder, name string, out *fuse.EntryOut) (*fs.Inode, syscall.Errno) {
	staged, isStaged := target.(*stagedObject)
	if !isStaged {
		return nil, syscall.EPERM
	}
	if errno := folder.publish(ctx, staged.path, name); errno != 0 {
		return nil, errno
	}
	return folder.Lookup(ctx, name, out)
}

// Rename publishes a staged object under its id, as Git does when it cannot link; nothing else is renamed.
func (folder *objectFolder) Rename(ctx context.Context, name string, newParent fs.InodeEmbedder, newName string, flags uint32) syscall.Errno {
	destination, isObjects := newParent.(*objectFolder)
	if !isObjects || !strings.HasPrefix(name, "tmp_obj_") {
		return syscall.EPERM
	}
	staged := folder.stagedPath(name)
	if errno := destination.publish(ctx, staged, newName); errno != 0 {
		return errno
	}
	return errnoOf(os.Remove(staged))
}

// Unlink drops a staged object; a published object is never deleted.
func (folder *objectFolder) Unlink(ctx context.Context, name string) syscall.Errno {
	if !strings.HasPrefix(name, "tmp_obj_") {
		return syscall.EPERM
	}
	return errnoOf(os.Remove(folder.stagedPath(name)))
}

// publish checks the staged bytes are the loose object the name says and hands it to trusted Git.
func (folder *objectFolder) publish(ctx context.Context, stagedPath, name string) syscall.Errno {
	view := folder.served.view
	if !isFanOutName(folder.relative) || len(name) != view.Repository.DigestWidth-2 {
		return syscall.EPERM
	}
	compressed, err := os.ReadFile(stagedPath)
	if err != nil {
		return errnoOf(err)
	}
	writer := ObjectWriter{Repository: view.Repository, MostBytes: view.ObjectMostBytes}
	if err := writer.Publish(ctx, folder.relative+name, compressed); err != nil {
		if errors.Is(err, ErrInvalidObject) {
			return syscall.EINVAL
		}
		return syscall.EIO
	}
	return 0
}

// isFanOutName is whether the name is a fan-out folder of the objects: two hexadecimal digits.
func isFanOutName(name string) bool {
	return len(name) == 2 && strings.Trim(name, "0123456789abcdef") == ""
}

// ---- refs: every ref read through Git as a file, the assigned branch moved only by its lock ----

type refFolder struct {
	fs.Inode
	served *servedView
	prefix string
}

func (folder *refFolder) lockName() string {
	return folder.served.view.Branch + ".lock"
}

func (folder *refFolder) Lookup(ctx context.Context, name string, out *fuse.EntryOut) (*fs.Inode, syscall.Errno) {
	full := folder.prefix + name
	if full == folder.lockName() {
		folder.served.mutex.Lock()
		held := folder.served.lock
		folder.served.mutex.Unlock()
		if held == nil {
			return nil, syscall.ENOENT
		}
		fillAttributes(&out.Attr, int64(len(held.contents)), 0o644)
		return folder.NewInode(ctx, &lockFile{served: folder.served}, fs.StableAttr{Mode: fuse.S_IFREG}), 0
	}
	refs, err := folder.served.view.refs(ctx)
	if err != nil {
		return nil, syscall.EIO
	}
	if _, isRef := refs[full]; isRef {
		fillAttributes(&out.Attr, int64(folder.served.view.Repository.DigestWidth+1), 0o444)
		return folder.NewInode(ctx, &refFile{served: folder.served, ref: full}, fs.StableAttr{Mode: fuse.S_IFREG}), 0
	}
	for ref := range refs {
		if strings.HasPrefix(ref, full+"/") {
			out.Attr.Mode = fuse.S_IFDIR | 0o755
			child := &refFolder{served: folder.served, prefix: full + "/"}
			return folder.NewInode(ctx, child, fs.StableAttr{Mode: fuse.S_IFDIR}), 0
		}
	}
	if strings.HasPrefix(folder.served.view.Branch, full+"/") {
		out.Attr.Mode = fuse.S_IFDIR | 0o755
		child := &refFolder{served: folder.served, prefix: full + "/"}
		return folder.NewInode(ctx, child, fs.StableAttr{Mode: fuse.S_IFDIR}), 0
	}
	return nil, syscall.ENOENT
}

func (folder *refFolder) Readdir(ctx context.Context) (fs.DirStream, syscall.Errno) {
	refs, err := folder.served.view.refs(ctx)
	if err != nil {
		return nil, syscall.EIO
	}
	seen := map[string]bool{}
	names := []string{}
	for ref := range refs {
		rest, inside := strings.CutPrefix(ref, folder.prefix)
		if !inside {
			continue
		}
		name, deeper, _ := strings.Cut(rest, "/")
		if _, known := seen[name]; !known {
			names = append(names, name)
		}
		seen[name] = seen[name] || deeper != ""
	}
	return listOf(names, seen), 0
}

// Create takes the assigned branch's lock, exclusively, sampling its tip once; no other ref may be locked.
func (folder *refFolder) Create(ctx context.Context, name string, flags uint32, mode uint32, out *fuse.EntryOut) (*fs.Inode, fs.FileHandle, uint32, syscall.Errno) {
	if folder.prefix+name != folder.lockName() {
		return nil, nil, 0, syscall.EPERM
	}
	served := folder.served
	served.mutex.Lock()
	defer served.mutex.Unlock()
	if served.lock != nil {
		return nil, nil, 0, syscall.EEXIST
	}
	branch, err := LockBranch(ctx, served.view.Repository, served.view.Branch)
	if err != nil {
		return nil, nil, 0, syscall.EIO
	}
	served.lock = &heldLock{branch: branch}
	fillAttributes(&out.Attr, 0, 0o644)
	node := folder.NewInode(ctx, &lockFile{served: served}, fs.StableAttr{Mode: fuse.S_IFREG})
	return node, &lockHandle{served: served}, fuse.FOPEN_DIRECT_IO, 0
}

// Rename publishes the held lock onto its own branch: Git moves the branch only if it still points at the tip the
// lock sampled. A moved branch answers EAGAIN and the lock is gone, as Git's own failed lock is.
func (folder *refFolder) Rename(ctx context.Context, name string, newParent fs.InodeEmbedder, newName string, flags uint32) syscall.Errno {
	destination, isRefs := newParent.(*refFolder)
	if !isRefs || folder.prefix+name != folder.lockName() || destination.prefix+newName != folder.served.view.Branch {
		return syscall.EPERM
	}
	served := folder.served
	served.mutex.Lock()
	held := served.lock
	served.lock = nil
	served.mutex.Unlock()
	if held == nil {
		return syscall.ENOENT
	}
	switch err := held.branch.Publish(ctx, held.contents); {
	case err == nil:
		return 0
	case errors.Is(err, ErrStaleTip):
		return syscall.EAGAIN
	case errors.Is(err, ErrInvalidTip):
		return syscall.EINVAL
	default:
		return syscall.EIO
	}
}

// Unlink discards the held lock, which never changes the branch.
func (folder *refFolder) Unlink(ctx context.Context, name string) syscall.Errno {
	if folder.prefix+name != folder.lockName() {
		return syscall.EPERM
	}
	folder.served.mutex.Lock()
	defer folder.served.mutex.Unlock()
	if folder.served.lock == nil {
		return syscall.ENOENT
	}
	folder.served.lock = nil
	return 0
}

// refFile is one ref's tip; the assigned branch reads as the tip its held lock sampled.
type refFile struct {
	fs.Inode
	served *servedView
	ref    string
}

func (file *refFile) contents(ctx context.Context) ([]byte, syscall.Errno) {
	served := file.served
	served.mutex.Lock()
	held := served.lock
	served.mutex.Unlock()
	if held != nil && file.ref == served.view.Branch {
		return []byte(held.branch.Tip() + "\n"), 0
	}
	refs, err := served.view.refs(ctx)
	if err != nil {
		return nil, syscall.EIO
	}
	tip, isRef := refs[file.ref]
	if !isRef {
		return nil, syscall.ENOENT
	}
	return []byte(tip + "\n"), 0
}

func (file *refFile) Open(ctx context.Context, flags uint32) (fs.FileHandle, uint32, syscall.Errno) {
	if isWriting(flags) {
		return nil, 0, syscall.EPERM
	}
	return nil, fuse.FOPEN_DIRECT_IO, 0
}

func (file *refFile) Read(ctx context.Context, handle fs.FileHandle, dest []byte, off int64) (fuse.ReadResult, syscall.Errno) {
	contents, errno := file.contents(ctx)
	if errno != 0 {
		return nil, errno
	}
	return readAt(contents, dest, off), 0
}

func (file *refFile) Getattr(ctx context.Context, handle fs.FileHandle, out *fuse.AttrOut) syscall.Errno {
	contents, errno := file.contents(ctx)
	if errno != 0 {
		return errno
	}
	fillAttributes(&out.Attr, int64(len(contents)), 0o444)
	return 0
}

// lockFile is the held lock of the assigned branch.
type lockFile struct {
	fs.Inode
	served *servedView
}

func (file *lockFile) Getattr(ctx context.Context, handle fs.FileHandle, out *fuse.AttrOut) syscall.Errno {
	file.served.mutex.Lock()
	defer file.served.mutex.Unlock()
	if file.served.lock == nil {
		return syscall.ENOENT
	}
	fillAttributes(&out.Attr, int64(len(file.served.lock.contents)), 0o644)
	return 0
}

// lockHandle takes what Git writes into the lock: at most one object id and a line break.
type lockHandle struct {
	served *servedView
}

func (handle *lockHandle) Write(ctx context.Context, data []byte, off int64) (uint32, syscall.Errno) {
	served := handle.served
	served.mutex.Lock()
	defer served.mutex.Unlock()
	held := served.lock
	if held == nil {
		return 0, syscall.EBADF
	}
	end := off + int64(len(data))
	if off != int64(len(held.contents)) || end > int64(held.branch.MostBytes()) {
		return 0, syscall.EFBIG
	}
	held.contents = append(held.contents, data...)
	return uint32(len(data)), 0
}

func (handle *lockHandle) Flush(ctx context.Context) syscall.Errno { return 0 }

func (handle *lockHandle) Fsync(ctx context.Context, flags uint32) syscall.Errno { return 0 }

// ---- the plain nodes ----

// fixedFile is read-only synthetic content.
type fixedFile struct {
	fs.Inode
	contents []byte
}

func (file *fixedFile) Open(ctx context.Context, flags uint32) (fs.FileHandle, uint32, syscall.Errno) {
	if isWriting(flags) {
		return nil, 0, syscall.EPERM
	}
	return nil, fuse.FOPEN_KEEP_CACHE, 0
}

func (file *fixedFile) Read(ctx context.Context, handle fs.FileHandle, dest []byte, off int64) (fuse.ReadResult, syscall.Errno) {
	return readAt(file.contents, dest, off), 0
}

func (file *fixedFile) Getattr(ctx context.Context, handle fs.FileHandle, out *fuse.AttrOut) syscall.Errno {
	fillAttributes(&out.Attr, int64(len(file.contents)), 0o444)
	return 0
}

// emptyFolder is a folder that holds nothing and takes nothing.
type emptyFolder struct {
	fs.Inode
}

func (folder *emptyFolder) Readdir(ctx context.Context) (fs.DirStream, syscall.Errno) {
	return fs.NewListDirStream(nil), 0
}

// historyFile is one file of the repository's history, read-only.
type historyFile struct {
	fs.Inode
	path string
}

func (file *historyFile) Open(ctx context.Context, flags uint32) (fs.FileHandle, uint32, syscall.Errno) {
	if isWriting(flags) {
		return nil, 0, syscall.EPERM
	}
	opened, err := os.Open(file.path)
	if err != nil {
		return nil, 0, errnoOf(err)
	}
	return &osHandle{file: opened}, fuse.FOPEN_KEEP_CACHE, 0
}

func (file *historyFile) Getattr(ctx context.Context, handle fs.FileHandle, out *fuse.AttrOut) syscall.Errno {
	return statInto(file.path, out, 0o444)
}

// stagedObject is a new loose object in the runner's private staging, before it is published.
type stagedObject struct {
	fs.Inode
	path string
}

func (file *stagedObject) Getattr(ctx context.Context, handle fs.FileHandle, out *fuse.AttrOut) syscall.Errno {
	return statInto(file.path, out, 0o444)
}

func (file *stagedObject) Open(ctx context.Context, flags uint32) (fs.FileHandle, uint32, syscall.Errno) {
	opened, err := os.Open(file.path)
	if err != nil {
		return nil, 0, errnoOf(err)
	}
	return &osHandle{file: opened}, 0, 0
}

// privateFile is the checkout's index or one of its own files in the runner's private folder.
type privateFile struct {
	fs.Inode
	path     string
	writable bool
}

func (file *privateFile) Open(ctx context.Context, flags uint32) (fs.FileHandle, uint32, syscall.Errno) {
	if isWriting(flags) && !file.writable {
		return nil, 0, syscall.EPERM
	}
	opened, err := os.OpenFile(file.path, int(flags)&^(syscall.O_CREAT|syscall.O_EXCL), 0o600)
	if err != nil {
		return nil, 0, errnoOf(err)
	}
	return &osHandle{file: opened}, 0, 0
}

func (file *privateFile) Getattr(ctx context.Context, handle fs.FileHandle, out *fuse.AttrOut) syscall.Errno {
	return statInto(file.path, out, 0o644)
}

// Setattr lets a writable file be cut to a length, as Git truncates the files it rewrites; nothing else.
func (file *privateFile) Setattr(ctx context.Context, handle fs.FileHandle, in *fuse.SetAttrIn, out *fuse.AttrOut) syscall.Errno {
	size, hasSize := in.GetSize()
	if !file.writable || !hasSize {
		return syscall.EPERM
	}
	if err := os.Truncate(file.path, int64(size)); err != nil {
		return errnoOf(err)
	}
	return statInto(file.path, out, 0o644)
}

// osHandle reads and writes an open file of the runner's own, at most mostBytes when it is set.
type osHandle struct {
	file      *os.File
	mostBytes int64
}

func (handle *osHandle) Read(ctx context.Context, dest []byte, off int64) (fuse.ReadResult, syscall.Errno) {
	read, err := handle.file.ReadAt(dest, off)
	if err != nil && !errors.Is(err, io.EOF) {
		return nil, errnoOf(err)
	}
	return fuse.ReadResultData(dest[:read]), 0
}

func (handle *osHandle) Write(ctx context.Context, data []byte, off int64) (uint32, syscall.Errno) {
	if handle.mostBytes > 0 && off+int64(len(data)) > handle.mostBytes {
		return 0, syscall.EFBIG
	}
	written, err := handle.file.WriteAt(data, off)
	if err != nil {
		return uint32(written), errnoOf(err)
	}
	return uint32(written), 0
}

func (handle *osHandle) Flush(ctx context.Context) syscall.Errno { return 0 }

func (handle *osHandle) Fsync(ctx context.Context, flags uint32) syscall.Errno {
	return errnoOf(handle.file.Sync())
}

func (handle *osHandle) Release(ctx context.Context) syscall.Errno {
	return errnoOf(handle.file.Close())
}

// ---- helpers ----

func isWriting(flags uint32) bool {
	return flags&(syscall.O_WRONLY|syscall.O_RDWR|syscall.O_TRUNC|syscall.O_APPEND) != 0
}

func readAt(contents, dest []byte, off int64) fuse.ReadResult {
	if off >= int64(len(contents)) {
		return fuse.ReadResultData(nil)
	}
	end := min(off+int64(len(dest)), int64(len(contents)))
	return fuse.ReadResultData(contents[off:end])
}

func fillAttributes(attributes *fuse.Attr, size int64, permissions uint32) {
	attributes.Size = uint64(size)
	attributes.Mode = fuse.S_IFREG | permissions
	attributes.Owner = fuse.Owner{Uid: uint32(os.Getuid()), Gid: uint32(os.Getgid())}
}

func statInto(path string, out *fuse.AttrOut, permissions uint32) syscall.Errno {
	info, err := os.Stat(path)
	if err != nil {
		return errnoOf(err)
	}
	fillAttributes(&out.Attr, info.Size(), permissions)
	return 0
}

func listOf(names []string, folders map[string]bool) fs.DirStream {
	sort.Strings(names)
	entries := make([]fuse.DirEntry, 0, len(names))
	for _, name := range names {
		mode := uint32(fuse.S_IFREG)
		if folders[name] {
			mode = fuse.S_IFDIR
		}
		entries = append(entries, fuse.DirEntry{Name: name, Mode: mode})
	}
	return fs.NewListDirStream(entries)
}

func errnoOf(err error) syscall.Errno {
	if err == nil {
		return 0
	}
	return fs.ToErrno(err)
}
