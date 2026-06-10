<?php

/**
 * Solutions Engineering Toolkit - Messaging Orchestration
 *
 * List_Report: Reads a CSV list of clients (comprising company name, CID, API key,
 * and API secret) and audits all lists for each client, generating detailed reporting
 * CSVs (including List Name, ID, Last Send, Email Count, Type, and Primary status).
 *
 * CLI Example: php List_Report.php --file clients.csv
 */

include __DIR__ . '/../Core/require.php';

$file = get_arg('--file', 'cid.csv');

if (!file_exists($file)) {
    die("\nError: The client list CSV file '$file' does not exist.\n\n");
}

$csv = fopen($file, 'r');
if (!$csv) {
    die("\nError: Could not open client list CSV file '$file'.\n\n");
}

$lines = 0;
while (!feof($csv)) {
    $count = fgets($csv);
    if ($count) {
        $lines++;
    }
}
fseek($csv, 0);
$lines = $lines - 1; // Subtract header row
echo "\nTotal clients to process: $lines\n";

$header = fgetcsv($csv, 1024, ","); // Get header schema

if (!$header) {
    fclose($csv);
    die("\nError: Empty or malformed client CSV header.\n\n");
}

$success = array();
$error = array();
$done = 0;

if (($handle = fopen($file, "r")) !== FALSE) {
    while (($data = fgetcsv($handle, 1024, ",")) !== FALSE) {
        if ($header !== $data) {
            $cust = array_combine($header, $data);
            if ($cust === false) {
                echo "\nSkipping row due to column count mismatch.\n";
                continue;
            }

            $company_name = str_replace(' ', '_', trim($cust['company_name']));
            $cid = trim($cust['cid']);
            $api_key = trim($cust['api_key']);
            $api_secret = trim($cust['api_secret']);

            echo "\n----------------------------------------\n";
            echo "Processing: $company_name - CID $cid\n";

            if (empty($api_key) || empty($api_secret)) {
                echo "Skipping client: API credentials are missing.\n";
                $error[$cid] = array(
                    'company_name' => $cust['company_name'],
                    'error' => 'MISSING_CREDENTIALS',
                    'error_msg' => 'API Key or Secret was empty in CSV'
                );
                continue;
            }

            $client = new Sailthru_Client($api_key, $api_secret);
            $get_list = $client->apiGet('list', array('limit' => 50000));

            $write_file = $company_name . "_" . $cid . ".csv";
            $write = fopen($write_file, "w");

            if (!$write) {
                echo "Error: Could not open file '$write_file' for writing.\n";
                continue;
            }

            if (isset($get_list['error'])) {
                fputcsv($write, array('Error Code', 'Error Message'));
                fputcsv($write, array($get_list['error'], $get_list['errormsg']));

                $error[$cid] = array(
                    'company_name' => $cust['company_name'],
                    'error' => $get_list['error'],
                    'error_msg' => $get_list['errormsg']
                );
                
                echo "Customer $company_name / CID $cid had an error:\n";
                echo "  Error Code: " . $get_list['error'] . "\n";
                echo "  Error Msg: " . $get_list['errormsg'] . "\n";
            } else {
                fputcsv($write, array('List Name', 'List ID', 'Last Send Time', 'Email Count', 'Valid Count', 'Create Time', 'Type', 'Primary/Secondary'));

                $lists = isset($get_list['lists']) ? $get_list['lists'] : array();
                $list_count = count($lists);
                echo "Lists found: $list_count\n";
                
                $success[] = $cid;

                foreach ($lists as $x) {
                    $get_list_id = $client->apiGet('list', array('list_id' => $x['list_id']));
                    
                    $send_time = (isset($get_list_id['send_time']) && $get_list_id['send_time'] !== null) ? $get_list_id['send_time'] : 'Not sent to';
                    $primary = (isset($get_list_id['primary']) && $get_list_id['primary'] === true) ? 'Primary' : 'Secondary';
                    $type = (isset($x['type']) && $x['type'] === 'normal') ? 'Natural' : 'Smart';

                    fputcsv($write, array(
                        $x['name'], 
                        $x['list_id'], 
                        $send_time, 
                        $x['email_count'], 
                        $x['valid_count'], 
                        $x['create_time'], 
                        $type, 
                        $primary
                    ));
                    
                    $list_count--;
                }
                echo "List audit report written to: $write_file\n";
            }

            fclose($write);
            $done++;
            echo "Progress: $done of $lines clients completed.\n";
        }
    }
    fclose($handle);
}

// Display Summary
echo "\n================ REPORT RUN SUMMARY ================\n";
if (count($success) > 0) {
    echo "Successful Client Audits (" . count($success) . "):\n";
    foreach ($success as $s) {
        echo "  - CID: $s\n";
    }
} else {
    echo "No successful client audits.\n";
}

if (count($error) > 0) {
    echo "\nFailed Client Audits (" . count($error) . "):\n";
    foreach ($error as $e => $d) {
        echo "  - CID: $e | Client: " . $d['company_name'] . "\n";
        echo "    Error Code: " . $d['error'] . " | Message: " . $d['error_msg'] . "\n";
    }
} else {
    echo "\nAll client audits completed successfully with zero errors.\n";
}
echo "====================================================\n\n";

fclose($csv);
?>
