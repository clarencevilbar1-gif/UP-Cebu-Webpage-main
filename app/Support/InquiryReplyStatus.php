<?php

namespace App\Support;

final class InquiryReplyStatus
{
    public static function splitQuotedEmail(string $body): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $body);
        $pattern = '/^On [^\n]*(?:\n(?!\s*>)[^\n]*){0,3}?wrote:[ \t]*\n(?:[ \t]*\n)*(?=>)(?:>[^\n]*(?:\n|$)|[ \t]*\n)+\z/m';
        if (preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE)) {
            $answer = rtrim(substr($text, 0, $match[0][1]));
            if ($answer !== '') {
                return [$answer, $match[0][0]];
            }
        }
        return [$body, null];
    }

    public static function preview(string $body): string
    {
        [$answer] = self::splitQuotedEmail($body);
        $answer = trim(preg_replace('/^\h*>.*$/m', '', $answer));
        $text = preg_replace('/\n\s*(?:kind regards|best regards|respectfully|sincerely|regards)[,!]?\h*\n.*/isu', '', $answer);
        $text = preg_replace('/\A(?:(?:dear\h+[^,!?\n]{1,70}|hello|hi|good (?:day|morning|afternoon|evening))[,!.]?\s*\n\s*)+/iu', '', $text);
        // Skip a standalone courtesy paragraph only when more content follows.
        $text = preg_replace('/\AThank you for [^.!?\n]{1,65}[.!](?: (?:We|I) appreciate [^.!?\n]{1,120}\.)?\h*\n\s*\n\s*(?=\S)/iu', '', $text);
        return \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', trim($text) ?: $answer), 220, '…');
    }

    public static function isCourtesyOnly(string $body): bool
    {
        [$answer] = self::splitQuotedEmail($body);
        $answer = preg_replace('/\n\s*(?:kind regards|best regards|respectfully|sincerely|regards)[,!]?\h*\n\h*[\p{L} .\x27-]{1,60}\s*\z/iu', '', $answer);
        $text = preg_replace('/\s+/u', ' ', trim(mb_strtolower($answer)));
        if (preg_match('/\A(?:noted|understood|received|acknowledged)(?:[,.! ]+(?:thanks|thank you))?[.! ]*\z/u', $text)) {
            return true;
        }
        // Match the complete response. Additional or unfamiliar wording needs a human reply.
        return (bool) preg_match('/\A(?:good day[,.! ]+)?(?:thank you|thanks|salamat)(?: (?:very much|so much|po))?(?: for (?:your|the) (?:help|response|assistance|information|clarification))?(?:[,.! ]+(?:that answers my question|that helps|understood))?[.! ]*\z/u', $text);
    }

    public static function confirmsAttendance(string $body, bool $strict = false): bool
    {
        [$answer] = self::splitQuotedEmail($body);
        $text = preg_replace('/\s+/u', ' ', str_replace('’', "'", mb_strtolower(trim($answer))));
        // Only unambiguous acknowledgments may bypass review on a closed thread.
        if ($strict) {
            return (bool) preg_match('/\A(?:(?:yes|thank you|thanks)[,.! ]+)*(?:(?:we|i)(?:\x27ll| (?:can|will)) (?:all )?(?:attend|be attending|be there)|(?:i|we) confirm (?:my|our) attendance|attendance confirmed)(?: as scheduled)?(?:[,.! ]+(?:thank you|thanks))?[.! ]*\z/u', $text);
        }
        if (preg_match('/[?？]|\b(?:not|no|never|cannot|can\x27t|won\x27t|unable|except|only|instead|but|however|if|unless|might|maybe|problem|conflict|need|please|kindly|request|clarify|wondering|change|switch|move|add|cancel\w*|reschedul\w*)\b/u', $text)) {
            return false;
        }
        return (bool) preg_match('/\b(?:(?:we|i|our team|all (?:\w+ )?of us)(?:\x27ll| (?:can|will)) (?:all )?(?:attend|be attending|be there)|confirm (?:my|our) attendance|attendance confirmed)\b/u', $text);
    }

    public static function suggestsDecision(string $body, bool $visitor): bool
    {
        $text = preg_replace('/\s+/u', ' ', str_replace('’', "'", mb_strtolower($body)));
        if (preg_match("/\b(?:no (?:admin )?(?:approval|decision)|(?:don't|do not|doesn't|does not) (?:need|require)|already (?:approved|declined)|(?:approval|decision) (?:is )?not (?:needed|required))\b/", $text)) {
            return false;
        }
        if ($visitor) {
            return (bool) preg_match('/\b(?:could|can|would) you (?:please )?approve\b|\b(?:please|kindly) (?:approve|confirm (?:my|our|the) (?:appointment|booking|reservation))\b|\b(?:request|seek)(?:ing)? (?:your |admin )?approval\b/', $text);
        }
        if (preg_match('/\b(?:once|when|after) (?:a|the|our) decision (?:has been|is) made\b/', $text)) {
            return true;
        }
        return (bool) preg_match('/\b(?:coordinate|check|consult|discuss|forward|refer|submit|speak|confirm|follow up)\b[^.!?]{0,65}\b(?:with|to) (?:our |the )?admin(?:istrator)?\b|\b(?:awaiting|pending|requires?|needs?|subject to|for) (?:an? |the |our )?(?:admin(?:istrator)?(?:\x27s)? )?(?:approval|decision)\b|\b(?:receive|have|get) (?:an? |the )?decision\b/', $text);
    }

    /** Suggest clock times only for one explicit same-day "from … to …" request. */
    public static function scheduleTimes(string $answer): array
    {
        [$answer] = self::splitQuotedEmail($answer);
        $text = preg_replace('/\s+/u', ' ', mb_strtolower($answer));
        $clock = '(0?[1-9]|1[0-2])(?::([0-5]\d))?\s*([ap])\.?m\b\.?';
        if (preg_match_all('/\b(?:\d{1,2}:\d{2}|\d{1,2}\s*[ap]\.?m\b)/u', $text) !== 2
            || preg_match('/\b(?:not|instead of|rather than|tomorrow|next day|or|utc|gmt)\b/u', $text)
            || !preg_match('/\bfrom '.$clock.' to '.$clock.'(?= (?:on |for )?(?:the )?same (?:day|date)\b|[?!]|\.?\z)/u', $text, $match)) {
            return [];
        }
        $format = static fn ($h, $m, $period) => sprintf('%02d:%02d', $h % 12 + ($period === 'p' ? 12 : 0), (int) $m);
        $original = $format($match[1], $match[2], $match[3]);
        $proposed = $format($match[4], $match[5], $match[6]);
        return $original === $proposed ? [] : compact('original', 'proposed');
    }

    public static function suggestedChange(string $answer): ?string
    {
        foreach (preg_split('/(?<=[!?])\s+|\R+/u', $answer) as $line) {
            // A modal alone ("we can attend") also occurs in booking confirmations.
            if (!preg_match('/\b(?:(?:could|can|would|may)\s+(?:we|i|you|our team|it be possible)\b|instead|prefer|need to|request|switch|move|reschedule|change|replace|add)\b/i', $line)) {
                continue;
            }
            if (preg_match('/\b(?:reschedul\w*|\d{1,2}:\d{2})\b/i', $line)) {
                return 'time';
            }
            foreach ([
                'format' => '/\b(online|virtual|zoom|video call|in person|in-person|hybrid)\b/i',
                'participants' => '/\b(attendees?|participants?|teammates?|members?|guests?|people|colleagues?)\b/i',
                'other' => '/\b(?:equipment|projector|materials|booking terms)\b/i',
                'location' => '/\b(venue|room|building|location|campus|meeting place)\b/i',
                'time' => '/\b(reschedul\w*|time|date|morning|afternoon|earlier|later|\d{1,2}:\d{2}|monday|tuesday|wednesday|thursday|friday)\b/i',
            ] as $kind => $pattern) {
                if (preg_match($pattern, $line)) {
                    return $kind;
                }
            }
        }
        return null;
    }

    public static function infer(string $body): string
    {
        $text = str_replace('’', "'", mb_strtolower($body));
        $sentences = preg_split('/(?<=[.!?])\s+|\R+/u', trim($text), flags: PREG_SPLIT_NO_EMPTY);
        $answer = false;
        $commitment = false;
        foreach ($sentences as $sentence) {
            // Optional invitations and negated requests do not require an email back.
            $clause = preg_replace('/\b(?:let us know if you have (?:any |further )?questions|feel free to (?:reply|ask|contact us)|(?:you (?:do not|don\'t) need to|no need to|please (?:do not|don\'t)) (?:send|submit|reply|provide)|nothing (?:else )?(?:that )?you (?:need to|must) \w+)\b/iu', '', $sentence);
            if (preg_match('/\b(?:could|can|would|will) you\b|\b(?:please|kindly|you (?:must|need to))\s+(?:also\s+)?(?:send|submit|provide|confirm|share|attach|upload|clarify|reply|tell us|let us know)\b|^(?:send|submit|confirm|attach|upload|provide|share)\b/i', $clause)
                || preg_match('/^(?:which|what|when|where|how|have you|do you|are you|is your)\b.*\?$/i', $clause)) {
                return 'waiting_for_inquirer';
            }
            $commitment = $commitment || preg_match("/\b(?:i|we)(?:'ll| will| shall| need to)|\b(?:our (?:team|office) will|get back to you|under review)\b/i", $clause);
            $answer = $answer || preg_match('/\b(?:bring|you (?:can|may)|is scheduled|is available|are available|office hours|required documents|you will need|is attached|we have confirmed)\b/i', $clause);
        }
        return $answer && !$commitment ? 'answered' : 'staff_follow_up';
    }
}
