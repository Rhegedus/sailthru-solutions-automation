<?php

/**
 * Solutions Engineering Toolkit - Ingestion Engines
 *
 * CSV-to-API: Reads user profiles from a CSV file and updates/creates them via
 * the Sailthru User API, optionally adding them to a specified list.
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

$file = get_arg('--file');  // Assign file based on CLI input
$list = get_arg('--list');  // Do you want to add users to a list?

if (!$file) {
    die("\nError: Please provide a CSV file using: --file 'path/to/file.csv'\n\n");
}

if (!file_exists($file)) {
    die("\nError: The specified file '$file' does not exist.\n\n");
}

$csv = fopen($file, 'r');
if (!$csv) {
    die("\nError: Could not open file '$file'.\n\n");
}

// Counting the number of lines in the file to read from
$lines = 0;
while (!feof($csv)) {
    $count = fgets($csv);
    if ($count) {
        $lines++;
    }
}
fseek($csv, 0);
$lines = $lines - 1; // Subtract header line

$blah = fgetcsv($csv, 1024, ","); // Get the header/keys of the fields

if (!$blah) {
    fclose($csv);
    die("\nError: Empty or malformed CSV header.\n\n");
}

$current = 1;
if (($handle = fopen($file, "r")) !== FALSE) {
    while (($data = fgetcsv($handle, 1024, ",")) !== FALSE) {
        if ($blah !== $data) {
            $new = array_combine($blah, $data);
            if ($new === false) {
                echo "\nSkipping line $current due to column count mismatch.\n";
                $current++;
                continue;
            }

            $keys = array_keys($new);
            $vals = array_values($new);

            $c = count($new);
            $x = 0;
            $vars = array();
            $pay = array();

            while ($x < $c) {
                $key_trimmed = trim($keys[$x]);
                $val_trimmed = trim($vals[$x]);

                if ($key_trimmed === "email") {
                    $pay['id'] = $val_trimmed;
                } else {
                    $vars[$key_trimmed] = $val_trimmed;
                }
                $x++;
            }

            $pay['vars'] = $vars;
            if ($list) {
                $pay['lists'] = array($list => 1);
            }

            $email = isset($pay['id']) ? $pay['id'] : '';
            echo "\n";
            echo "Line $current of $lines";
            echo "\n";
            echo "Email: $email";
            echo "\n";

            if (empty($email)) {
                echo "Warning: Line $current has no email address. Skipping.\n";
            } else {
                $response = $client->apiPost('user', $pay);
                var_dump($response);
            }
            $current++;
        }
    }
    fclose($handle);
}

echo "\nCompleted.\n\n";
fclose($csv);
?>
