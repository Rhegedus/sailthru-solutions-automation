<?php

/**
 * Solutions Engineering Toolkit - Ingestion Engines
 *
 * Spider_from_file: Reads a list of URLs from a text file, extracts/parses
 * each URL, and triggers Sailthru content spidering/updates via the Content API.
 */

include __DIR__ . '/../Core/require.php';

$acct = get_arg('--acct') ?: get_arg('--user');
$api_key = get_arg('--key');
$api_secret = get_arg('--secret');
$test = get_arg('--test');  // Pass --test if you want a dry-run to print payload without calling the API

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

// Define the file location and if you want to re-spider the content
$file = get_arg('--file');
$spider = get_arg('--spider', 0); // Default to 0 if not specified

if (!$file) {
    die("\nError: Please specify the file containing URLs using: --file 'path/to/urls.txt'\n\n");
}

if (!file_exists($file)) {
    die("\nError: The specified file '$file' does not exist.\n\n");
}

$handle = fopen($file, 'r');
if ($handle) {
    $line_num = 1;
    while (($line = fgets($handle, 2056)) !== false) {
        $line = trim($line);
        if (empty($line)) {
            continue;
        }

        // If the line contains a URL or is a URL
        if (strpos($line, 'http') !== false || strpos($line, 'url') !== false) {
            $url = $line;
            
            // Clean up JSON or CSV line format if it contains quote wraps
            if (strpos($line, 'http') !== false) {
                $strpos1 = strpos($line, 'http');
                $strpos2 = strpos($line, '"', $strpos1);
                if ($strpos2 !== false) {
                    $url = substr($line, $strpos1, $strpos2 - $strpos1);
                } else {
                    $url = substr($line, $strpos1);
                }
            }

            echo "\nProcessing line $line_num: $url\n";

            $data = array();
            $data['url'] = $url;
            $data['spider'] = $spider;

            if ($test !== null) {
                echo "[TEST RUN] Would API POST content:\n";
                print_r($data);
            } else {
                $response = $client->apiPost('content', $data);
                echo "Response:\n";
                if (is_array($response) || is_object($response)) {
                    foreach ($response as $key => $val) {
                        echo "$key: ";
                        if (is_array($val) || is_object($val)) {
                            print_r($val);
                        } else {
                            echo "$val";
                        }
                        echo "\n";
                    }
                } else {
                    var_dump($response);
                }
            }
        }
        $line_num++;
    }
    fclose($handle);
} else {
    echo "Error: Failed to open file '$file'.\n";
}

echo "\nCompleted.\n\n";
?>
