<?php

/**
 * Solutions Engineering Toolkit - Messaging Orchestration
 *
 * Copy_Template: Copies templates (specified by ID in a CSV file) from a source
 * Sailthru account to a destination Sailthru account.
 *
 * CLI Example: php Copy_Template.php --from-key FROM_KEY --from-secret FROM_SECRET --to-key TO_KEY --to-secret TO_SECRET --file templates.csv
 */

include __DIR__ . '/../Core/require.php';

// Account to copy templates FROM (Source)
$from_key = get_arg('--from-key') ?: getenv('SAILTHRU_FROM_API_KEY');
$from_secret = get_arg('--from-secret') ?: getenv('SAILTHRU_FROM_API_SECRET');

// Account to copy templates TO (Destination)
$to_key = get_arg('--to-key') ?: getenv('SAILTHRU_TO_API_KEY');
$to_secret = get_arg('--to-secret') ?: getenv('SAILTHRU_TO_API_SECRET');

$file = get_arg('--file', 'template_ids.csv');

if (!$from_key || !$from_secret || !$to_key || !$to_secret) {
    echo "\n[ERROR] Source and destination credentials are required.\n";
    echo "Provide via CLI arguments:\n";
    echo "  --from-key <key> --from-secret <secret> --to-key <key> --to-secret <secret>\n";
    echo "Or set environment variables:\n";
    echo "  SAILTHRU_FROM_API_KEY, SAILTHRU_FROM_API_SECRET\n";
    echo "  SAILTHRU_TO_API_KEY, SAILTHRU_TO_API_SECRET\n\n";
    exit(1);
}

if (!file_exists($file)) {
    die("\nError: Template IDs CSV file '$file' does not exist.\n\n");
}

$client_from = new Sailthru_Client($from_key, $from_secret);
$client_to = new Sailthru_Client($to_key, $to_secret);

$templ_ids = file($file);
$lines = count($templ_ids);

echo "\nProcessing $lines template(s) to copy...\n";

$copied = "";
$x = 1;

foreach ($templ_ids as $templ) {
    $templ = trim($templ);
    if (empty($templ) || $templ === "template_id") {
        $x++;
        continue;
    }

    echo "\n----------------------------------------\n";
    echo "Line $x of $lines | Template ID/Name: $templ\n";
    $x++;

    $data = array('template_id' => $templ);
    $response = $client_from->apiGet('template', $data);

    if (isset($response['error'])) {
        echo "Error fetching template '$templ' from source: " . $response['errormsg'] . "\n";
        continue;
    }

    // Capture template fields
    $tem = array();
    $tem['template'] = isset($response['name']) ? $response['name'] : '';
    $tem['public_name'] = isset($response['public_name']) ? $response['public_name'] : '';
    $tem['from_name'] = isset($response['from_name']) ? $response['from_name'] : '';
    $tem['from_email'] = isset($response['from_email']) ? $response['from_email'] : '';
    $tem['replyto_email'] = isset($response['replyto_email']) ? $response['replyto_email'] : '';
    $tem['subject'] = isset($response['subject']) ? $response['subject'] : '';
    $tem['content_html'] = isset($response['content_html']) ? $response['content_html'] : '';
    $tem['content_text'] = isset($response['content_text']) ? $response['content_text'] : '';
    $tem['is_link_tracking'] = isset($response['is_link_tracking']) ? $response['is_link_tracking'] : 0;
    $tem['is_google_analytics'] = isset($response['is_google_analytics']) ? $response['is_google_analytics'] : 0;
    $tem['setup'] = isset($response['setup']) ? $response['setup'] : '';
    $tem['data_feed'] = isset($response['data_feed_url']) ? $response['data_feed_url'] : '';
    $tem['link_params'] = isset($response['link_params']) ? $response['link_params'] : '';

    echo "Copying template: '" . $tem['template'] . "'\n";

    // Post to destination account
    $response_to = $client_to->apiPost('template', $tem);

    if (isset($response_to['error'])) {
        echo "Error creating/updating template in destination: " . $response_to['errormsg'] . "\n";
    } else {
        echo "Successfully copied.\n";
        $copied .= " " . $templ;
    }
}

echo "\n----------------------------------------\n";
echo "Templates that were successfully copied:\n$copied\n\n";
?>
