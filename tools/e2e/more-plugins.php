<?php
// Checks which of two vocative plugins answers for a shortcode, in one email for a whole batch.
// Usage: php more-plugins.php fallback|locale|setting, by what the main language is chosen.

require __DIR__ . '/functions.php';

[, $mode] = $argv;
$own = $expected['language'];
$second = 'eo'; // SecondVocativeBundle
$fallbackLanguage = $own === 'cs' || $own < $second ? $own : $second;
$mainLanguage = [
    'fallback' => $fallbackLanguage,
    'locale' => $own,
    // the setting runs on an English Mautic, so it has to choose what the fallback would not
    'setting' => $fallbackLanguage === $own ? $second : $own,
][$mode];

function requestPage(string $url, ?array $post = null): string
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEFILE => '/tmp/e2e-cookies',
        CURLOPT_COOKIEJAR => '/tmp/e2e-cookies',
    ]);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($body === false || $status >= 400) {
        fwrite(STDERR, "FAIL $url: HTTP $status " . substr(strip_tags((string)$body), 0, 500) . "\n");
        exit(1);
    }

    return $body;
}

/** @return array<string, mixed> values of a form as a browser sends them */
function readForm(string $html, string $formName): array
{
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8">' . $html); // it warns about every tag of HTML 5
    $xpath = new DOMXPath($document);
    $pairs = [];
    $fields = $xpath->query("//form[@name='$formName']//*[(self::input or self::select or self::textarea) and @name and not(@disabled)]");
    foreach ($fields as $field) {
        $name = $field->getAttribute('name');
        if ($field->nodeName === 'select') {
            foreach ($xpath->query('.//option[@selected]', $field) as $option) {
                $pairs[] = urlencode($name) . '=' . urlencode($option->getAttribute('value'));
            }
        } elseif (!in_array($field->getAttribute('type'), ['checkbox', 'radio'], true) || $field->hasAttribute('checked')) {
            $value = $field->nodeName === 'textarea' ? $field->textContent : $field->getAttribute('value');
            $pairs[] = urlencode($name) . '=' . urlencode($value);
        }
    }
    parse_str(implode('&', $pairs), $values);

    return $values;
}

function logIn(): void
{
    global $mautic;
    // a session of another mode would skip the login form and keep the locale it had
    if (is_file('/tmp/e2e-cookies')) {
        unlink('/tmp/e2e-cookies');
    }
    $login = requestPage("$mautic/s/login");
    if (preg_match('~name="_csrf_token"[^>]*value="([^"]+)"~', $login, $matches) !== 1) {
        fwrite(STDERR, "FAIL no login form: " . substr(strip_tags($login), 0, 300) . "\n");
        exit(1);
    }
    requestPage("$mautic/s/login_check", ['_username' => 'admin', '_password' => 'Maut1cR0cks!', '_csrf_token' => $matches[1]]);
}

$configUrl = "$mautic/s/config/edit?tab=vocativeconfig";
if ($mode === 'locale') {
    logIn();
    $page = requestPage($configUrl);
    $file = "/plugin/Translations/{$expected['locale']}/messages.ini";
    $translations = is_file($file) ? parse_ini_file($file) : false;
    $keys = ['mautic.config.tab.vocativeconfig', 'mautic.vocative.main_language', 'mautic.vocative.main_language.default'];
    foreach ([...$keys, 'mautic.vocative.main_language.tooltip'] as $key) {
        if (!isset($translations[$key])) {
            $failed = true;
            fwrite(STDERR, "FAIL $file has no $key\n");
            continue;
        }
        // Mautic's form theme writes the tooltip raw
        $text = in_array($key, $keys, true) ? htmlspecialchars($translations[$key]) : $translations[$key];
        check("configuration in {$expected['locale']}, $key", $page, $text);
    }
}
if ($mode === 'setting') {
    logIn();
    $page = requestPage($configUrl);
    check('configuration', $page, 'config[vocativeconfig][vocative_main_language]');
    $form = readForm($page, 'config');
    $form['config']['vocativeconfig']['vocative_main_language'] = $mainLanguage;
    // Mautic older than 7.3 saves all tabs at once, and these required fields are empty after an installation.
    $requiredColumns = ['leadconfig' => ['contact_columns' => ['id']], 'companyconfig' => ['company_columns' => ['id']]];
    foreach ($requiredColumns as $tab => $columns) {
        if (str_contains($page, "config[$tab][" . key($columns) . ']')) {
            $form['config'][$tab] = $columns + ($form['config'][$tab] ?? []);
        }
    }
    unset($form['config']['buttons']);
    $form['config']['buttons']['apply'] = '';
    preg_match('~<form name="config"[^>]*action="([^"]+)"~', $page, $matches);
    $answer = requestPage($mautic . html_entity_decode($matches[1] ?? '/s/config/edit'), $form);
    preg_match_all('~name="(config[^"]+)"|A value is required|should not contain extra fields~', strstr($answer, 'has-error') ?: '', $errors);
    if ($errors[0] !== []) {
        fwrite(STDERR, 'FAIL configuration was not saved: ' . implode(' ', array_slice($errors[0], 0, 3)) . "\n");
    }
    $saved = readForm(requestPage($configUrl), 'config')['config']['vocativeconfig']['vocative_main_language'] ?? 'nothing';
    check('configuration, saved main language', $saved, $mainLanguage);
}

$name = $expected['male'];
$vocatives = [$own => $expected['maleVocative'], $second => "ho $name", 'de' => $name];
$main = $vocatives[$mainLanguage];
$contactLanguages = [$expected['locale'] => $vocatives[$own], 'eo' => $vocatives[$second], 'de' => $name, '' => $main];
$field = '{contactfield=firstname}';
$recipients = sendSegmentEmail(
    "Main language by $mode",
    array_map(
        fn (string $locale): array => ['firstname' => $name] + ($locale === '' ? [] : ['preferred_locale' => $locale]),
        array_combine(array_keys($contactLanguages), array_keys($contactLanguages))
    ),
    [
        'subject' => "Hi [$field|vocative(lang={contactfield=preferred_locale})]!",
        'customHtml' => "<html><body><p>main [$field|vocative], own [$field|vocative_$own], second [$field|vocative_$second],"
            . " named [$field|vocative(lang=$own)] [$field|vocative(lang=$second)], unknown [$field|vocative_de],"
            . " of contact [$field|vocative(lang={contactfield=preferred_locale})], subject {subject}</p></body></html>",
        'plainText' => "[$field|vocative] [$field|vocative_$own] [$field|vocative_$second]",
    ]
);
foreach ($contactLanguages as $locale => $vocative) {
    $message = readEmail($recipients[$locale]);
    $description = "main language by $mode, contact with locale '$locale'";
    check("$description, batch size", $message['X-Batch-Size'], (string)count($contactLanguages));
    check("$description, subject", $message['Subject'], "Hi $vocative!");
    check(
        "$description, body",
        $message['HTML'],
        "main $main, own {$vocatives[$own]}, second {$vocatives[$second]}, named {$vocatives[$own]} {$vocatives[$second]},"
        . " unknown $name, of contact $vocative, subject Hi $vocative!"
    );
    check("$description, plain text", $message['Text'], "$main {$vocatives[$own]} {$vocatives[$second]}");
}

exit($failed ? 1 : 0);
