<?php

/**
 * Solutions Engineering Toolkit - Client Workflows (Wowcher)
 *
 * manual_campaign: Specialized workflow script that reads geographical locations
 * from a text file and dynamically schedules campaign blasts (deals campaigns)
 * with incremental offsets to prevent bulk throttling.
 */

require_once __DIR__ . '/../../Core/require.php';

date_default_timezone_set('Europe/London');

$testing = 1;

if ($testing == 1) {
    // Masked credentials - fetch securely via environment variables or fall back to mock
    $api_key = getenv('SAILTHRU_API_KEY') ?: 'sandbox-api-key';
    $api_secret = getenv('SAILTHRU_API_SECRET') ?: 'sandbox-api-secret';
    $report_email = 'solutions-alerts@example.com';
    $template_name = '003 Local Refactoring';
} else {
    // Production settings - masked and dynamically retrieved
    $api_key = getenv('SAILTHRU_API_KEY') ?: 'sandbox-api-key';
    $api_secret = getenv('SAILTHRU_API_SECRET') ?: 'sandbox-api-secret';
    $report_email = 'solutions-alerts@example.com';
    $template_name = '003 Original Local Draft';
}

$client = new Sailthru_Client($api_key, $api_secret);

$date = date('d-m-o', strtotime('now'));
$schedule_time = 'now';

$location_file = __DIR__ . '/location.txt';
if (!file_exists($location_file)) {
    die("Error: The location config file 'location.txt' is missing from: " . __DIR__ . "\n");
}

$location = file($location_file);

$i = 0;
$x = 0;

foreach ($location as $l) {
    $l = strtolower(trim($l));
    if (empty($l)) {
        continue;
    }
    
    $loc_send = $l . "_send";
    $name = $l . ' Daily Deals ' . $date;
    
    // Incremental staggering (schedule offset grows by 2 minutes every 5 locations)
    if ($i % 5 == 0 && $i != 0) {
        $x = $x + 2;
        $time = "+" . $x . " minutes";
        $schedule_time = $time;
    }

    $data = array();
    $data['list'] = $loc_send;
    $data['name'] = $name;
    $data['copy_template'] = $template_name;
    $data['report_email'] = $report_email;
    $data['schedule_time'] = $schedule_time;
    
    $i++;

    echo "\nScheduling blast: '$name' for list '$loc_send' at '$schedule_time'...\n";
    $response = $client->apiPost('blast', $data);

    print_r($response);
}

echo "\n Done \n (ノ^_^)ノ┻━┻ ┬─┬ ノ( ^_^ノ) \n";
?>
