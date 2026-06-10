<?php

/**
 * Solutions Engineering Toolkit - Messaging Orchestration
 *
 * Send: Command-line client to send/schedule individual or batch transactional emails
 * using templates. Ideal for testing transactional dispatching and templating.
 */

include __DIR__ . '/../Core/require.php';

$acct = get_arg('--acct') ?: get_arg('--user');
$api_key = get_arg('--key');
$api_secret = get_arg('--secret');

$email = get_arg('--email');
$template = get_arg('--template');
$schedule_time_val = get_arg('--schedule');
$start_time = get_arg('--start_time');
$end_time = get_arg('--end_time');
$headers_Cc = get_arg('--CC');
$headers_Bc = get_arg('--BC');
$headers_replyto = get_arg('replyto');
$test_val = get_arg('--test');
$behalf_email = get_arg('--behalf');
$limit_name = get_arg('--limit');
$limit_within = get_arg('--limitwithin');
$limit_conflict = get_arg('--conflict');
$number = get_arg('--n', 1); // How many times do you want this to run? Good for load/loop testing.

if ($acct === null && $api_key === null && $api_secret === null) {
    echo "\n\n";
    echo "Either an agent/account name is required (--user 'name' or --acct 'name').\n";
    echo "Or an API key and secret is required.\n";
    echo "(--key 'api key' --secret 'api secret')\n";
    die("\n");
} elseif ($acct !== null) {
    $client = userkey($acct);
} elseif ($api_key === null) {
    die("\n\nIf not using a configured profile, please enter an API key using: --key 'api key'\n\n");
} elseif ($api_secret === null) {
    die("\n\nIf not using a configured profile, please enter an API secret using: --secret 'api secret'\n\n");
} else {
    $client = new Sailthru_Client($api_key, $api_secret);
}

if (!empty($argv[1]) && strtolower($argv[1]) == 'help') {
    echo "\n\n";
    echo "This is the Help for Send.php.\n";
    echo "There are 2 required entries for the Send API call.\n";
    echo "1- Template Name (--template 'template name')\n";
    echo "2- Email address (--email 'email address')\n";
    echo "\n";
    echo "There are several optional params that can be passed as well.\n";
    echo "Options:\n\n";
    echo "Option: schedule_time (--schedule 'time'):\n";
    echo " Description: To send the email at some point in the future,\n";
    echo "   otherwise it will send immediately. Any date recognized\n";
    echo "   by PHP's strtotime function is valid, but be sure to\n";
    echo "   specify timezone or use a UTC time to avoid confusion.\n";
    echo "   You may also use relative time; see Examples below.\n";
    echo " Example: 'tomorrow 09:30 UTC' or '+1 day' or 'now'\n";
    echo "\n";
    echo "Option: schedule_time['start_time'] (--start_time 'time'):\n";
    echo " Description: Set a start_time when using Personalized Send Time.\n";
    echo "\n";
    echo "Option: schedule_time['end_time'] (--end_time 'time'):\n";
    echo " Description: Set an end_time when using Personalized Send Time.\n";
    echo "\n";
    die();
}

$data = array();

if (!empty($email)) {
    $data['email'] = trim($email);
} else {
    die("\n\nYou forgot to provide an email address (required): --email 'email@example.com'\n\n");
}

if (!empty($template)) {
    $data['template'] = trim($template);
} else {
    die("\n\nYou forgot to specify a template (required): --template 'Template Name'\n\n");
}

// Set up headers
$headers = array();
if (!empty($headers_Cc)) {
    $headers['Cc'] = $headers_Cc;
}
if (!empty($headers_Bc)) {
    $headers['Bc'] = $headers_Bc;
}
if (!empty($headers_replyto)) {
    $headers['replyto'] = $headers_replyto;
}

$options = array();
if (!empty($headers)) {
    $options['headers'] = $headers;
}
if (!empty($test_val)) {
    $options['test'] = $test_val;
}
if (!empty($behalf_email)) {
    $options['behalf_email'] = $behalf_email;
}

// Set up schedule_time
$schedule = array();
if (!empty($schedule_time_val)) {
    $data['schedule_time'] = $schedule_time_val;
} elseif (!empty($start_time) && !empty($end_time)) {
    $schedule['start_time'] = $start_time;
    $schedule['end_time'] = $end_time;
    $data['schedule_time'] = $schedule;
}

// Set up limits
$limit = array();
if (!empty($limit_name)) {
    $limit['name'] = $limit_name;
    if (!empty($limit_within)) {
        $limit['within_time'] = $limit_within;
    }
    if (!empty($limit_conflict)) {
        $limit['conflict'] = $limit_conflict;
    }
    $options['limit'] = $limit;
}

if (!empty($options)) {
    $data['options'] = $options;
}

$number = intval($number);
if ($number <= 0) {
    $number = 1;
}

$i = 0;
while ($i < $number) {
    $response = $client->apiPost('send', $data);
    $i++;
    echo "\nSend Attempt: $i of $number\n";
    var_dump($response);
}

echo "\nCompleted.\n\n";
?>
