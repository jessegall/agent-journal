package terminal

import (
	"strings"

	"journal-runner/hostapi"
)

// matchesRedactRule is whether enough of the rule's keywords appear on the rows.
func matchesRedactRule(rule hostapi.RedactRule, rows []string) bool {
	text := strings.ToLower(strings.Join(rows, "\n"))
	present := 0
	for _, keyword := range rule.Keywords {
		if strings.Contains(text, strings.ToLower(keyword)) {
			present++
		}
	}
	return rule.MinKeywords > 0 && present >= rule.MinKeywords
}

// isRedacted is whether any of the rules matches the rows.
func isRedacted(rules []hostapi.RedactRule, rows []string) bool {
	for _, rule := range rules {
		if matchesRedactRule(rule, rows) {
			return true
		}
	}
	return false
}
