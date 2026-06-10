<?php

/**
 * Solutions Engineering Toolkit - Messaging Orchestration
 *
 * Check_if_user_exists: Reads a CSV file of emails (one per line) and queries
 * the Sailthru User API to check if each user exists, writing the results
 * (Email, Present (Y/N)) to a new output CSV file.
 *
 * CLI Example: php Check_if_user_exists.php --user robert --read read.csv --write write.csv
 */

include __DIR__ . '/../Core/require.php';

$acct = get_arg('--acct') ?: get_arg('--user');
$api_key = get_arg('--key');
$api_secret = get_arg('--secret');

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

$read_file = get_arg('--read');  // File to read emails from - CSV format (1 email per line)
$write_file = get_arg('--write');  // CSV File to write results to

if (!$read_file || !$write_file) {
    die("\nError: Please specify both reading and writing files:\n  --read 'read.csv' --write 'write.csv'\n\n");
}

if (!file_exists($read_file)) {
    die("\nError: Reading file '$read_file' does not exist.\n\n");
}

$read = fopen($read_file, "r");
$write = fopen($write_file, "w");

if (!$read || !$write) {
    if ($read) fclose($read);
    if ($write) fclose($write);
    die("\nError: Failed to open read or write files.\n\n");
}

// Counting the number of lines in the file to read from
$lines = 0;
while (!feof($read)) {
    $count = fgets($read);
    if ($count) {
        $lines++;
    }
}
echo "\nTotal lines to process: $lines\n";
fseek($read, 0);  // Reset pointer to start of file

$i = 0;
$error_count = 0;
$noerror_count = 0;
$found_list = array();
$not_found_list = array();

// Write the header of the output CSV file
fputcsv($write, array('email', 'Present (Y or N)'));

// Process each email line
while (($row = fgetcsv($read, 1024, ",")) !== FALSE) {
    if (empty($row) || !isset($row[0])) {
        continue;
    }

    $t_email = trim($row[0]);
    if (empty($t_email) || $t_email === 'email') {
        // Skip header or empty rows
        continue;
    }

    $i++;
    echo "\nProcessing: Line $i of $lines | Email: $t_email\n";

    $data = array('id' => $t_email);
    $response = $client->apiGet('user', $data);

    $error_string = "User not found with email: " . $t_email;

    // Check if the email was successfully retrieved
    if (!isset($response['errormsg'])) {
        echo "Status: FOUND\n";
        $found_list[] = $t_email;
        fputcsv($write, array($t_email, 'Y'));
        $noerror_count++;
    } elseif ($response['errormsg'] === $error_string || strpos($response['errormsg'], 'not found') !== false) {
        echo "Status: NOT FOUND\n";
        $not_found_list[] = $t_email;
        fputcsv($write, array($t_email, 'N'));
        $error_count++;
    } else {
        echo "Status: API ERROR\n";
        print_r($response);
        fputcsv($write, array($t_email, 'ERROR: ' . $response['errormsg']));
        $error_count++;
    }
}

// Display summary results
echo "\n";
echo "================ SUMMARY ================\n";
echo "Total emails found: $noerror_count\n";
echo "Emails found: " . implode(", ", $found_list) . "\n";
echo "Total emails not found: $error_count\n";
echo "Emails not found: " . implode(", ", $not_found_list) . "\n";
echo "=========================================\n\n";

fclose($write);
fclose($read);
?>
