"""Relay a Codex TUI and submit Journal work at an empty prompt."""

import errno
import fcntl
import json
import os
from pathlib import Path
import pty
import select
import signal
import subprocess
import sys
import tempfile
import termios
import time
import tty
import unicodedata

TRANSCRIPT_BYTES = 262144
TRANSCRIPT_LINES = 100
TURN_EVENTS = {"task_started", "task_complete", "turn_aborted", "user_message"}


def latest_turn(home):
    try:
        path = max(home.glob("sessions/*/*/*/rollout-*.jsonl"), key=lambda file: file.stat().st_mtime_ns)
        with path.open("rb") as transcript:
            size = transcript.seek(0, os.SEEK_END)
            transcript.seek(max(0, size - TRANSCRIPT_BYTES))
            tail = transcript.read(TRANSCRIPT_BYTES)
    except (OSError, ValueError):
        return None

    # A worker may still be writing the last record.
    lines = tail.split(b"\n")[:-1]
    for line in reversed(lines[-TRANSCRIPT_LINES:]):
        try:
            event = json.loads(line)
        except (ValueError, UnicodeError):
            continue
        if isinstance(event, dict) and event.get("type") == "event_msg":
            payload = event.get("payload")
            if isinstance(payload, dict) and payload.get("type") in TURN_EVENTS:
                return path, event.get("timestamp"), payload["type"]
    return None


def write_all(fd, content):
    remaining = memoryview(content)
    while remaining:
        remaining = remaining[os.write(fd, remaining):]


def prompt_bytes(work):
    text = work.decode("utf-8").replace("\r\n", "\n").replace("\r", "\n")
    text = "".join(char for char in text if char in "\n\t" or unicodedata.category(char) != "Cc")
    return b"\x1b[200~" + text.strip("\n").encode() + b"\x1b[201~\r"


def relay(master, wake):
    home = Path(os.environ["CODEX_HOME"])
    turn = None
    draft = False
    poll = None
    waiting = b""
    poll_after = 0.0

    with tempfile.TemporaryFile() as reply:
        try:
            while True:
                ready, _, _ = select.select([0, master], [], [], 0.25)
                previous = turn
                turn = latest_turn(home)
                idle = turn is not None and turn[2] == "task_complete"
                if turn != previous and idle:
                    draft = False

                if 0 in ready:
                    keys = os.read(0, 65536)
                    if not keys:
                        break
                    draft = True
                    write_all(master, keys)
                if master in ready:
                    try:
                        screen = os.read(master, 65536)
                    except OSError as error:
                        if error.errno != errno.EIO:
                            raise
                        break
                    if not screen:
                        break
                    write_all(1, screen)

                if poll is not None and poll.poll() is not None:
                    reply.seek(0)
                    waiting = reply.read()
                    reply.seek(0)
                    reply.truncate()
                    poll = None
                    poll_after = time.monotonic() + 1
                if not idle or draft:
                    continue
                if waiting:
                    write_all(master, prompt_bytes(waiting))
                    waiting = b""
                    draft = True
                elif poll is None and time.monotonic() >= poll_after:
                    poll = subprocess.Popen(
                        ["sh", wake, "terminal"], stdin=subprocess.DEVNULL, stdout=reply, stderr=subprocess.DEVNULL,
                        start_new_session=True,
                    )
        finally:
            if poll is not None:
                os.killpg(poll.pid, signal.SIGTERM)
                poll.wait()


def main(wake, command):
    settings = termios.tcgetattr(0)
    size = fcntl.ioctl(0, termios.TIOCGWINSZ, bytes(8))
    child, master = pty.fork()
    if child == 0:
        fcntl.ioctl(0, termios.TIOCSWINSZ, size)
        os.execvp(command[0], command)

    def resize(_signal, _frame):
        new_size = fcntl.ioctl(0, termios.TIOCGWINSZ, bytes(8))
        fcntl.ioctl(master, termios.TIOCSWINSZ, new_size)

    def stop(signum, _frame):
        os.kill(child, signum)

    signal.signal(signal.SIGWINCH, resize)
    signal.signal(signal.SIGTERM, stop)
    signal.signal(signal.SIGHUP, stop)
    try:
        tty.setraw(0)
        relay(master, wake)
    finally:
        termios.tcsetattr(0, termios.TCSADRAIN, settings)
        os.close(master)
        _, status = os.waitpid(child, 0)
    return os.waitstatus_to_exitcode(status)


if __name__ == "__main__":
    sys.exit(main(sys.argv[1], sys.argv[2:]))
