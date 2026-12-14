"""Read only messages addressed to TTBDO conversation reply aliases."""
import email.policy
import imaplib
import json
import re
import ssl
import sys
from email.parser import BytesParser
from html import unescape


def checked(result):
    status, data = result
    if status != "OK":
        raise RuntimeError("Gmail mailbox operation failed")
    return data


def read_replies(settings):
    with imaplib.IMAP4_SSL("imap.gmail.com", timeout=20,
                           ssl_context=ssl.create_default_context()) as mailbox:
        checked(mailbox.login(settings["email"], settings["password"]))
        checked(mailbox.select("INBOX", readonly=True))
        if settings.get("check"):
            return {"connected": True}
        validity = mailbox.response("UIDVALIDITY")[1][0].decode()
        since = settings["uid"] if settings["validity"] == validity else 0
        matches = checked(mailbox.uid("search", None, "UID", f"{since + 1}:*",
                                      "HEADER", "To", '"+ttbdo-"'))[0].split()
        replies = []
        for uid in [int(value) for value in matches if int(value) > since][:30]:
            data = checked(mailbox.uid("fetch", str(uid), "(BODY.PEEK[]<0.262144>)"))
            literal = next((part[1] for part in data if isinstance(part, tuple)), None)
            if literal is None:
                continue
            msg = BytesParser(policy=email.policy.default).parsebytes(literal)
            targets = getattr(msg["To"], "addresses", ())
            senders = getattr(msg["From"], "addresses", ())
            local, domain = settings["email"].lower().split("@")
            prefix = local.split("+")[0] + "+ttbdo-"
            for target in targets:
                token = target.username.lower().removeprefix(prefix)
                if (target.domain.lower() != domain or not target.username.lower().startswith(prefix)
                        or not re.fullmatch("[0-9a-f]{32}", token) or len(senders) != 1
                        or msg.get("Auto-Submitted", "no").lower() != "no"):
                    continue
                part = msg.get_body(preferencelist=("plain", "html"))
                body = ""
                if part:
                    raw = part.get_payload(decode=True) or b""
                    try:
                        body = raw.decode(part.get_content_charset() or "utf-8", errors="replace")
                    except LookupError:
                        body = raw.decode("utf-8", errors="replace")
                    if part.get_content_type() == "text/html":
                        body = unescape(re.sub("<[^>]+>", " ", body))
                replies.append({"token": token, "sender": senders[0].addr_spec,
                                "key": str(msg.get("Message-ID") or f"{validity}/{uid}"),
                                "body": body.strip()[:12000] or "[Reply contains no displayable text. Check the office mailbox.]"})
            since = uid
        return {"validity": validity, "uid": since, "replies": replies}


if __name__ == "__main__":
    print(json.dumps(read_replies(json.load(sys.stdin))))
