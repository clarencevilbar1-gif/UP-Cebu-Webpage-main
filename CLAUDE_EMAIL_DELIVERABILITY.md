# UP Cebu TTBDO | Gmail spam investigation

**Handoff for Claude · December 15, 2026 · Philippine time · Branch `codex-work`**

**Current status — paused before changing senders.** Please review the evidence and advise on the next diagnostic step. The developer wants reliable first-contact delivery while preserving replies to existing inquiries. This handoff supplements the older `CODEX_HANDOFF.md`. The current working tree includes uncommitted changes and new files.

## What we know

Gmail repeatedly delivered legitimate test receipts to Spam for recipients who had never received TTBDO mail. The warning said “This message is similar to messages that were identified as spam in the past.” The developer suspects Gmail flagged their account. **We have no confirmation of an account-wide spammer designation.**

The strongest lead is the configured personal Gmail account. A manually composed message from that account also landed in Spam, bypassing the website entirely. A similar manual test from a different Gmail account reached Primary. This shows the problem can occur without Laravel. It leaves sender identity, sending history, wording, recipient history and other filtering signals open. The tests were small and sequential. We did not establish that both manual tests used the same recipient or identical headers.

## Live test record

Placement comes from the developer and Gmail screenshots. Header findings below come from downloaded originals. Personal addresses, reply tokens and credentials are omitted.

| Test | Observed result |
|---|---|
| Early sender trials and #16–17 | Changing the sender briefly produced Primary. Subsequent receipts, including #16 and #17, went to Spam. Retests continued to show the similarity warning. #18 showed the updated on-screen Spam/Junk guidance. Its placement was not established. |
| #19, before threading changes | First Admin response went to Spam. Staff reply after takeover reached Primary. Automated approval went to Spam. Staff appointment details and automated booking-change acknowledgment reached Primary. Final Staff rescheduling confirmation went to Spam. |
| #20, fresh recipient, standardized subject and headers | Receipt at 12:57 AM and first Admin reply at 1:00 AM both went to Spam. Gmail Conversation View was on. After both were manually marked Not Spam, they still appeared as separate inbox rows. The receipt predated the consistent Reply-To change. |
| #20, after recipient interaction | Visitor replied to the Admin message. The one-use plain-text Admin reply reached Primary at 9:21 AM. Branded HTML returned at 9:25 AM and reached Primary. Automated approval at 9:32 AM, Staff confirmation at 9:36 AM and subsequent clarification also reached Primary and joined the active thread. The original receipt remained separate. |
| #21, fresh recipient | Branded initial receipt went to Spam with the same warning after the consistent reply address was implemented. No follow-up grouping result recorded. |
| Next fresh recipient, receipt number unverified | The developer confirmed the one-use plain-text receipt had no branding and still went to Spam. The original HTML format resumes automatically. No raw headers examined for this receipt. |
| Manual Gmail comparison | First attempt accidentally used a different sender and reached Primary. The repeat used the actual website sender in Gmail's compose window and went to Spam. No website, SMTP code or Laravel template was involved in either manual send. |

The manual test used the subject **Consultation inquiry**. The suggested message was a short acknowledgment thanking the recipient, promising an update and signing off as UP Cebu TTBDO. The instructions were to omit automatic signatures, links, attachments and images. The delivered originals have yet to be compared.

The plain-text tests changed both formatting and wording. Removing HTML alone did not ensure inbox placement. The successful #20 replies followed both manual Not Spam feedback and visitor engagement. We cannot credit the improvement to threading, the reply address, HTML or plain text alone. A different recipient is also a different test condition.

## What the original emails showed

- **#19** — Compared “Booking change under review” in Primary with “Response to your inquiry” in Spam. Same sender, recipient, sending IP, Gmail authentication results, HTML design and multipart plain-text/HTML structure. SPF, DKIM and DMARC passed on both. Subjects, message bodies and individual reply tokens differed. Neither had threading headers. The resolved reply repeated some reply instructions. No proof that repetition caused Spam.
- **#20** — Both originals passed SPF, DKIM and DMARC. Both subjects matched. The Admin reply's `In-Reply-To` and `References` matched the receipt's exact `Message-ID`, also verified against the local database. The receipt was HTML-only without a Reply-To. The reply had both MIME parts and a tokenized Reply-To. Gmail displayed them separately despite the matching IDs. The reason is unknown.
- Authentication passed for the Gmail sending domain in these samples. It does not authenticate the account as a university mailbox. We have no equivalent header comparison for the two manual sends. The earlier #16 original was supplied separately.

## Current application behavior

Local Laravel 12 app in Docker at `localhost:8080`. The Admin-configured sender is a personal Gmail mailbox with display name **UP Cebu TTBDO**. The branded footer lists an institutional contact. Access to an authorized institutional sending mailbox has not been established.

| Code | What matters |
|---|---|
| `app/Mail/InquiryMailer.php` and `app/Http/Controllers/Admin/MailSenderController.php` | Admin settings store one sender in `mail_senders` row 1 with an encrypted App Password. Laravel builds SMTP over TLS to `smtp.gmail.com` port 465 and sets From to that account. Runtime transport was verified. Local `MAIL_MAILER=log` and `127.0.0.1:2525` are defaults bypassed by this path. No reason found to edit the mail settings in `.env`. |
| `app/Mail/InquiryThread.php` | Stable subject `UP Cebu TTBDO — Inquiry #<id>`. Stores the receipt ID and individual message IDs. Links sent and received messages with the root and recent valid IDs. Message IDs serve threading, never authorization or routing. |
| `app/Http/Controllers/InquiryController.php`, `app/Mail/InquiryApprovedMail.php`, `app/Mail/InquiryDeclinedMail.php`, `resources/views/emails/inquiries/` | Receipt, decisions and correspondence share the thread subject. A per-inquiry token now sets Reply-To starting at the receipt. Existing inquiries reuse the latest sent legacy token when available. Old message tokens still work. |
| `scripts/inquiry_mailbox.py` and `app/Console/Commands/SyncInquiryReplies.php` | Reads only the configured Gmail INBOX via IMAP. Matches `+ttbdo-<token>` recipients, validates the visitor address, deduplicates imports, and notifies the current owner. Mailbox cursor is keyed by sender. Receipt replies can import before claim. |
| `routes/console.php` | Sync reduced from two minutes to 30 seconds with overlap protection. Four successive runs verified. Dashboard checks every 15 seconds. Arrival and display latency can vary. |

Two local migrations were applied on December 15, `000001_add_inquiry_email_ids` and `000002_add_inquiry_reply_token`. The temporary local/test switches used cache keys `inquiry:plain-once:20` and `inquiry:plain-receipt-once`. Both experiments have run. The code paths remain dormant unless rearmed. No permanent plain-text switch was made.

**Last recorded automated run** — 79 tests passed, 881 assertions with isolated test mail. Run `docker compose exec -T app php artisan test --compact` to repeat. These tests verify application behavior. Gmail placement requires live observation.

## Preserve these verified workflows

- #19 verified Staff takeover during an Admin conversation, approval, resolution, reopening for rescheduling, preservation of the original booking pending review, and Staff follow-up after change approval.
- #20 verified automatic handoff after Admin approval. A visitor replied to an older Admin email after Staff resolved the inquiry. Staff received the notification, ownership stayed with Staff, the conversation reopened and approval remained intact. A later courtesy-only reply was recorded without reopening or creating another alert.
- The logged-in role changes the signature and handling responsibility. The configured mailbox sends the email. Only Admin makes approval decisions. Keep the existing safeguards against wrong senders and duplicate imports.

## Decision before the next test

**Do not switch the live sender casually.** Saving another mailbox replaces row 1. Previously delivered Reply-To addresses still target the old mailbox. The importer would stop checking it, even though the database still recognizes those tokens. This could silently interrupt active inquiries.

1. Compare redacted originals from the two manual Gmail tests if available. Confirm the exact recipient history, From and display name, subject, body, automatic signature, authentication and Gmail warning. Keep raw files, mailbox credentials and full reply tokens private.
2. If another comparison is needed, use a separate test environment or manual Gmail sends with consenting recipients. Keep wording, identity and format consistent, record placement before moving or replying, and avoid repeated unsolicited tests. Avoid changing the live mailbox just to compare senders.
3. Before a real sender change, propose how to keep receiving replies at the old address. One option is to retain old mailbox access during a transition and poll each authorized mailbox with its own cursor. Verify replies to old and new messages, duplicate prevention and Staff takeover before retiring the old mailbox.
4. Retest a fresh inquiry from receipt through first Admin reply, then a visitor reply and Staff handoff. Check initial placement and grouping separately. For deployment, coordinate an authorized institutional sender with university IT. No sender or template can guarantee Primary.

**Questions for Claude** — What does the manual comparison establish? What is the smallest useful next test? How would you preserve old reply addresses during sender rotation? Please distinguish observed facts from hypotheses and discuss the plan before changing the live sender or sending mail.

The developer prefers one realistic test step at a time and pauses to verify screenshots. Keep #20 resolved and leave #21 unchanged during investigation.
