{ sub(/^[[:space:]]+/, "") }
$0 == "path = " ENVIRON["EXPECTED_PLIST"] { has_path=1 }
$0 == "program = " ENVIRON["EXPECTED_EXECUTABLE"] { has_program=1 }
$0 == "arguments = {" { in_arguments=1; next }
in_arguments && $0 == "}" { in_arguments=0; next }
in_arguments { arguments[++count]=$0 }
END {
    exit !(has_path && has_program && count == 2 &&
        arguments[1] == ENVIRON["EXPECTED_EXECUTABLE"] && arguments[2] == ENVIRON["EXPECTED_RESERVATION"])
}
