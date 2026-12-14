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

    public static function isCourtesyOnly(string $body): bool
    {
        [$answer] = self::splitQuotedEmail($body);
        $text = preg_replace('/\s+/u', ' ', trim(mb_strtolower($answer)));
        // Match the complete response. Additional or unfamiliar wording needs a human reply.
        return (bool) preg_match('/\A(?:good day[,.! ]+)?(?:thank you|thanks|salamat)(?: (?:very much|so much|po))?(?: for (?:your|the) (?:help|response|assistance|information|clarification))?(?:[,.! ]+(?:that answers my question|that helps|understood))?[.! ]*\z/u', $text);
    }

    public static function suggestedChange(string $answer): ?string
    {
        foreach (preg_split('/(?<=[!?])\s+|\R+/u', $answer) as $line) {
            if (!preg_match('/\b(?:could|can|would|may|instead|prefer|need to|request|switch|move|reschedule|change|replace|add)\b/i', $line)) {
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
