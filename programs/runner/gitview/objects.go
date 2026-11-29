package gitview

import (
	"bytes"
	"compress/zlib"
	"context"
	"crypto/sha1"
	"crypto/sha256"
	"encoding/hex"
	"errors"
	"fmt"
	"hash"
	"io"
	"slices"
	"strconv"
	"strings"
)

// ErrInvalidObject refuses a loose object whose bytes are not the object its name says: not zlib, a header that is
// not canonical, another size or type, or another digest.
var ErrInvalidObject = errors.New("the loose object is not the object its name says")

// objectTypes are the object types a loose object may be.
var objectTypes = []string{"blob", "tree", "commit", "tag"}

// headerMostBytes is the most a loose object's header takes: the longest type, a space, a size and a zero byte.
const headerMostBytes = 32

// ObjectWriter publishes the loose objects a writer's Git makes in its private staging: each is inflated under a
// limit, its header, size, type and digest checked, and its content handed to trusted Git, whose id must match.
type ObjectWriter struct {
	Repository Repository
	// MostBytes is the most one object may hold once inflated.
	MostBytes int64
}

// Publish adds the loose object to the repository under its id; an object already there with the same content is
// already published.
func (writer ObjectWriter) Publish(ctx context.Context, id string, compressed []byte) error {
	if len(id) != writer.Repository.DigestWidth || strings.Trim(id, "0123456789abcdef") != "" {
		return ErrInvalidObject
	}
	objectType, content, err := writer.inflate(compressed)
	if err != nil {
		return err
	}
	if digest := writer.digestOf(objectType, content); digest != id {
		return ErrInvalidObject
	}
	if _, err := writer.Repository.git(ctx, nil, "cat-file", "-e", id); err == nil {
		return nil
	}
	written, err := writer.Repository.git(ctx, bytes.NewReader(content), "hash-object", "-w", "--stdin", "-t", objectType)
	if err != nil {
		return fmt.Errorf("git did not take the object %s: %w", id, err)
	}
	if written != id {
		return ErrInvalidObject
	}
	return nil
}

// inflate is the object's type and content, its canonical header checked: one known type, a space, its size in
// decimal without a leading zero, a zero byte, then exactly that many bytes.
func (writer ObjectWriter) inflate(compressed []byte) (string, []byte, error) {
	reader, err := zlib.NewReader(bytes.NewReader(compressed))
	if err != nil {
		return "", nil, ErrInvalidObject
	}
	defer reader.Close()
	// A header is at most a type, a space, a decimal size and a zero byte; anything longer is refused by its size.
	inflated, err := io.ReadAll(io.LimitReader(reader, writer.MostBytes+headerMostBytes))
	if err != nil {
		return "", nil, ErrInvalidObject
	}
	header, content, found := bytes.Cut(inflated, []byte{0})
	if !found {
		return "", nil, ErrInvalidObject
	}
	objectType, size, found := strings.Cut(string(header), " ")
	declared, sizeErr := strconv.ParseInt(size, 10, 64)
	isCanonical := found && sizeErr == nil && strconv.FormatInt(declared, 10) == size &&
		declared == int64(len(content)) && declared <= writer.MostBytes
	if !isCanonical || !slices.Contains(objectTypes, objectType) {
		return "", nil, ErrInvalidObject
	}
	return objectType, content, nil
}

// digestOf is the object id Git gives the content of the type, in the repository's hash.
func (writer ObjectWriter) digestOf(objectType string, content []byte) string {
	var digest hash.Hash = sha1.New()
	if writer.Repository.DigestWidth == 64 {
		digest = sha256.New()
	}
	fmt.Fprintf(digest, "%s %d\x00", objectType, len(content))
	digest.Write(content)
	return hex.EncodeToString(digest.Sum(nil))
}
