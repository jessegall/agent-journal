package host

import (
	"bytes"
	"encoding/binary"
	"errors"
	"io"
	"testing"
)

func framedExcerpt(stream byte, printed string) []byte {
	header := make([]byte, 8)
	header[0] = stream
	binary.BigEndian.PutUint32(header[4:], uint32(len(printed)))
	return append(header, printed...)
}

func TestEachExcerptOfAContainersLogKeepsTheStreamItWasPrintedOn(t *testing.T) {
	log := bytes.NewReader(append(framedExcerpt(1, "build 1.2.3\n"), framedExcerpt(2, "signed in\n")...))

	first, _ := NextPrinted(log)
	second, _ := NextPrinted(log)
	_, ended := NextPrinted(log)

	if string(first.Bytes) != "build 1.2.3\n" || first.IsError || string(second.Bytes) != "signed in\n" ||
		!second.IsError || !errors.Is(ended, io.EOF) {
		t.Fatalf("the log read as %+v, %+v, then %v", first, second, ended)
	}
}
