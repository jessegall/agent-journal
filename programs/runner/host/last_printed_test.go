package host

import "testing"

// TestThePrintedTailStartsAtALine keeps the end of a process's output within its byte limit from the first line that
// starts inside it, so no line, and no value in it, is cut at its start; a single line is kept cut as it is.
func TestThePrintedTailStartsAtALine(t *testing.T) {
	cases := []struct {
		printed string
		most    int
		want    string
	}{
		{"short\n", 64, "short\n"},
		{"first line\nsecond\nthird\n", 15, "second\nthird\n"},
		{"one very long line without a break", 10, "ut a break"},
	}
	for _, kept := range cases {
		if got := string(lastWholeLines([]byte(kept.printed), kept.most)); got != kept.want {
			t.Fatalf("%q within %d bytes kept %q, want %q", kept.printed, kept.most, got, kept.want)
		}
	}
}
