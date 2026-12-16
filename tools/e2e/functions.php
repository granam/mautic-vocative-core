<?php
// Shared by the scripts sending emails. They run inside the Mautic container: Mautic answers on localhost,
// Mailpit on its service name.

function request(string $method, string $url, ?array $data = null, bool $withAuth = true)
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);
    if ($withAuth) {
        curl_setopt($curl, CURLOPT_USERPWD, 'admin:Maut1cR0cks!');
    }
    if ($data !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    if ($body === false || $status >= 400) {
        fwrite(STDERR, "FAIL $method $url: HTTP $status " . curl_error($curl) . ' ' . substr((string)$body, 0, 500) . "\n");
        exit(1);
    }

    return json_decode($body, true);
}

$failed = false;
function check(string $description, string $haystack, string $needle)
{
    global $failed;
    if (strpos($haystack, $needle) === false) {
        $failed = true;
        fwrite(STDERR, "FAIL $description: '$needle' not found in: " . substr($haystack, 0, 300) . "\n");

        return;
    }
    echo "ok   $description contains '$needle'\n";
}

$mautic = 'http://localhost';
$mailpit = 'http://mailpit:8025';
// What the language of the plugin makes of a male and a female name and of their aliases.
$expected = require '/expectations/expected.php';

/** @return array{Subject: string, HTML: string, Text: string, X-Batch-Size: string} the only email with that subject */
function readEmail(string $recipient, string $subjectPart = ''): array
{
    global $mailpit;
    $query = "to:$recipient" . ($subjectPart === '' ? '' : " subject:\"$subjectPart\"");
    $found = request('GET', "$mailpit/api/v1/search?query=" . urlencode($query), null, false)['messages'];
    if (count($found) !== 1) {
        fwrite(STDERR, "FAIL $query: " . count($found) . " emails instead of 1\n");
        exit(1);
    }
    $message = request('GET', "$mailpit/api/v1/message/{$found[0]['ID']}", null, false);
    $headers = request('GET', "$mailpit/api/v1/message/{$found[0]['ID']}/headers", null, false);

    return [
        'Subject' => $message['Subject'],
        'HTML' => html_entity_decode($message['HTML'], ENT_QUOTES, 'UTF-8'),
        'Text' => $message['Text'],
        'X-Batch-Size' => implode($headers['X-Batch-Size'] ?? ['not sent by the batch transport']),
    ];
}

/**
 * @param array<string, array<string, string>> $contacts their fields by anything
 * @return array<string, string> their email addresses
 */
function sendSegmentEmail(string $segmentName, array $contacts, array $email): array
{
    global $mautic;
    $segment = request('POST', "$mautic/api/segments/new", ['name' => $segmentName, 'isPublished' => true])['list'];
    $recipients = [];
    foreach ($contacts as $key => $fields) {
        $recipients[$key] = bin2hex(random_bytes(6)) . '@example.com';
        $contact = request('POST', "$mautic/api/contacts/new", $fields + ['email' => $recipients[$key]])['contact'];
        request('POST', "$mautic/api/segments/{$segment['id']}/contact/{$contact['id']}/add");
    }
    $email = request('POST', "$mautic/api/emails/new", $email + [
        'name' => $segmentName,
        'emailType' => 'list',
        'lists' => [$segment['id']],
        'isPublished' => true,
    ])['email'];
    $result = request('POST', "$mautic/api/emails/{$email['id']}/send");
    check($segmentName, 'sent to ' . ($result['sentCount'] ?? '?'), 'sent to ' . count($contacts));

    return $recipients;
}
