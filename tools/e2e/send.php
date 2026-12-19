<?php
// Sends real emails through the installed Mautic to a contact and checks in Mailpit that the plugin vocalized them,
// then reads a dynamic web content the way a visited page does.

require __DIR__ . '/functions.php';

$recipient = 'single.' . time() . '@example.com';

$contact = request('POST', "$mautic/api/contacts/new", ['firstname' => $expected['male'], 'email' => $recipient])['contact'];

/** @return array the message as Mailpit got it */
function sendEmail(array $contact, string $recipient, string $subject, string $html): array
{
    global $mautic, $mailpit;
    $email = request('POST', "$mautic/api/emails/new", [
        'name' => 'Vocative E2E',
        'subject' => $subject,
        'customHtml' => "<html><body><p>$html</p></body></html>",
        'emailType' => 'template',
        'isPublished' => true,
    ])['email'];
    check('HTML stored by Mautic', $email['customHtml'], $html);
    $alreadyReceived = request('GET', "$mailpit/api/v1/messages", null, false)['total'];
    request('POST', "$mautic/api/emails/{$email['id']}/contact/{$contact['id']}/send");

    for ($attempt = 0; $attempt < 20; $attempt++) {
        $mailbox = request('GET', "$mailpit/api/v1/messages", null, false);
        if ($mailbox['total'] > $alreadyReceived) {
            return request('GET', "$mailpit/api/v1/message/{$mailbox['messages'][0]['ID']}", null, false);
        }
        sleep(1);
    }
    fwrite(STDERR, "FAIL no email for $recipient arrived in Mailpit\n");
    exit(1);
}

/** @return array the slot as the tracking script of a visited page gets it */
function visitPageWithSlot(string $slotName): array
{
    global $mautic;
    $curl = curl_init();
    $cookies = [];
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        // Mautic 4.4 sends only Secure cookies and curl itself would not return them over plain HTTP
        CURLOPT_HEADERFUNCTION => function ($curl, string $header) use (&$cookies): int {
            if (preg_match('~^Set-Cookie:\s*([^;]+)~i', $header, $matches)) {
                $cookies[] = $matches[1];
            }

            return strlen($header);
        },
        // Mautic does not track visitors from local and private addresses
        CURLOPT_HTTPHEADER => ['X-Forwarded-For: 203.0.113.7'],
    ]);
    // Only the page hit creates the visitor's contact, a slot alone is given to nobody.
    foreach (["$mautic/mtc/event?page_url=http%3A%2F%2Fexample.com%2F", "$mautic/dwc/$slotName"] as $url) {
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_COOKIE, implode('; ', $cookies));
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($body === false || $status >= 400) {
            fwrite(STDERR, "FAIL GET $url: HTTP $status " . curl_error($curl) . ' ' . substr((string)$body, 0, 500) . "\n");
            exit(1);
        }
    }

    return json_decode($body, true) ?: ['content' => "(nothing, HTTP $status)"];
}

// Any vocalized name in the body would fix the same name in the subject too, so the subject is tried alone.
$message = sendEmail($contact, $recipient, 'Hi [{contactfield=firstname}|vocative]!', 'Without a name.');
check('subject without any name in the body', $message['Subject'], "Hi {$expected['maleVocative']}!");

$message = sendEmail(
    $contact,
    $recipient,
    'Hi [{contactfield=firstname}|vocative]!',
    'Dear [{contactfield=firstname}|vocative],'
    . " alias [{contactfield=firstname}|vocative({$expected['aliases']})],"
    . " fixed [{$expected['female']}|vocative]. Subject: {subject}"
);
check('subject', $message['Subject'], "Hi {$expected['maleVocative']}!");
$html = html_entity_decode($message['HTML'], ENT_QUOTES, 'UTF-8');
check('body, contactfield token', $html, "Dear {$expected['maleVocative']},");
check('body, male alias', $html, "alias {$expected['maleAlias']},");
check('body, fixed name', $html, "fixed {$expected['femaleVocative']}.");
check('body, subject repeated', $html, "Subject: Hi {$expected['maleVocative']}!");
check('body has no unprocessed shortcode', strpos($html, '|vocative') === false ? 'clean' : $html, 'clean');

$name = "{$expected['male']} [VIP]";
$contact = request('POST', "$mautic/api/contacts/new", ['firstname' => $name, 'email' => "note.$recipient"])['contact'];
check('name with a note stored by Mautic', $contact['fields']['all']['firstname'], $name);
$message = sendEmail(
    $contact,
    "note.$recipient",
    'Hi [{contactfield=firstname}|vocative]!',
    'Dear [<em>{contactfield=firstname}</em>|vocative], alias'
    . " [<strong>{contactfield=firstname}</strong>|vocative({$expected['aliases']})],"
    . " other alias [<em>{$expected['female']}</em>|vocative(wrong!,right!)]."
);
check('subject, name with a note', $message['Subject'], "Hi {$expected['maleVocative']}!");
$html = html_entity_decode($message['HTML'], ENT_QUOTES, 'UTF-8');
check('body, tags in shortcodes', $html, "Dear <em>{$expected['maleVocative']}</em>, alias {$expected['maleAlias']}, other alias right!.");
check('body, tags are not encoded', $message['HTML'], 'Dear <em>');
$plainText = preg_replace('~\s+~', ' ', $message['Text']); // Mautic wraps lines
check('plain text, tags in shortcodes', $plainText, "Dear _{$expected['maleVocative']}_, alias {$expected['maleAlias']}, other alias right!.");

$contact = request('POST', "$mautic/api/contacts/new", ['email' => "nameless.$recipient"])['contact'];
$message = sendEmail(
    $contact,
    "nameless.$recipient",
    'No name',
    "Hi [<strong>{contactfield=firstname}</strong>|vocative({$expected['aliases']})]!"
);
check('body, tags without a name', $message['HTML'], "Hi {$expected['emptyAlias']}!");

// An anonymous visitor has no first name, so the third alias is used.
request('POST', "$mautic/api/dynamiccontents/new", [
    'name' => 'Vocative E2E',
    'slotName' => 'vocative-e2e',
    'content' => "Hi [{contactfield=firstname}|vocative({$expected['aliases']})] and [{$expected['female']}|vocative]!",
    'isCampaignBased' => false,
    'isPublished' => true,
    'filters' => [[
        'glue' => 'and',
        'field' => 'firstname',
        'object' => 'lead',
        'type' => 'text',
        'operator' => 'empty',
        'filter' => null,
        'display' => null,
    ]],
]);
$dynamicContent = visitPageWithSlot('vocative-e2e');
check('dynamic web content for a visitor', $dynamicContent['content'], "Hi {$expected['emptyAlias']} and {$expected['femaleVocative']}!");

exit($failed ? 1 : 0);
