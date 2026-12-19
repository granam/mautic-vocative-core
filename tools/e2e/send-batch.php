<?php
// Sends one segment email to several contacts through the batch transport of BatchMailBundle and checks that each of
// them got their own name.

require __DIR__ . '/functions.php';

$vocatives = [
    $expected['male'] => $expected['maleVocative'],
    $expected['female'] => $expected['femaleVocative'],
    "{$expected['male']} [VIP]" => $expected['maleVocative'],
];
$shortcode = '[{contactfield=firstname}|vocative]';
$fixed = "[{$expected['female']}|vocative]";
$recipients = sendSegmentEmail(
    'Vocative batch',
    array_map(fn (string $name): array => ['firstname' => $name], array_combine(array_keys($vocatives), array_keys($vocatives))),
    [
        'subject' => "Hi $shortcode!",
        'customHtml' => "<html><body><p>Dear $shortcode, plain {contactfield=firstname}, fixed $fixed, bold [<strong>{contactfield=firstname}</strong>|vocative].</p><p>Subject: {subject}</p></body></html>",
        'plainText' => "Text for $shortcode.",
    ]
);
foreach ($vocatives as $name => $vocative) {
    $message = readEmail($recipients[$name]);
    check("batch for $name, batch size", $message['X-Batch-Size'], (string)count($vocatives));
    check("batch for $name, subject", $message['Subject'], "Hi $vocative!");
    check("batch for $name, body", $message['HTML'], "Dear $vocative, plain $name, fixed {$expected['femaleVocative']}, bold <strong>$vocative</strong>.");
    check("batch for $name, subject repeated in the body", $message['HTML'], "Subject: Hi $vocative!");
    check("batch for $name, plain text", $message['Text'], "Text for $vocative.");
}

// A token given by the sender: the contact's name is used only inside the token, not in the email itself.
$recipient = 'token.' . time() . '@example.com';
$contact = request('POST', "$mautic/api/contacts/new", ['firstname' => $expected['female'], 'email' => $recipient])['contact'];
$email = request('POST', "$mautic/api/emails/new", [
    'name' => 'Vocative sender token',
    'subject' => 'Token of the sender',
    'customHtml' => '<html><body><p>{greeting}</p></body></html>',
    'emailType' => 'template',
    'isPublished' => true,
])['email'];
request('POST', "$mautic/api/emails/{$email['id']}/contact/{$contact['id']}/send", [
    'tokens' => ['{greeting}' => 'Hi [{contactfield=firstname}|vocative], {contactfield=firstname}: {subject}'],
]);
check(
    'sender token',
    readEmail($recipient)['HTML'],
    "Hi {$expected['femaleVocative']}, {$expected['female']}: Token of the sender"
);

exit($failed ? 1 : 0);
