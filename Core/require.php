<?php

/**
 * Solutions Engineering Toolkit - Core Require & Env Router
 *
 * Centralized script to handle argument parsing, dynamic environment variable loading,
 * API client instantiation, and helper utilities.
 */

// Load the SDK Client Wrapper files
require_once __DIR__ . '/../SDK-Integrations/PHP/sailthru/Sailthru_Client.php';
require_once __DIR__ . '/../SDK-Integrations/PHP/sailthru/Sailthru_Client_Exception.php';
require_once __DIR__ . '/../SDK-Integrations/PHP/sailthru/Sailthru_Util.php';

/**
 * Parse arguments from the global command-line argv array.
 *
 * @param string $arg Command-line argument name (e.g., '--user')
 * @param mixed $default Default value to return if not set
 * @return mixed
 */
function get_arg($arg, $default = null) {
    if (!isset($GLOBALS['argv'])) {
        return $default;
    }
    $i = array_search($arg, $GLOBALS['argv']);
    if ($i === false) {
        return $default;
    } else {
        return isset($GLOBALS['argv'][$i+1]) ? $GLOBALS['argv'][$i+1] : $default;
    }
}

/**
 * Instantiate a Sailthru client dynamically for an engineer profile.
 * Prioritizes suffix environment keys (e.g. SAILTHRU_API_KEY_ROBERT) before standard keys.
 *
 * @param string $user Profile username
 * @return Sailthru_Client
 */
function userkey($user = null) {
    if ($user === null || $user === '') {
        $user = get_arg('--user') ?: get_arg('--acct');
    }

    $key = null;
    $secret = null;
    $suffix = '';

    if ($user !== null && $user !== '') {
        $user = strtolower(trim($user));
        $suffix = strtoupper(str_replace(['-', ' '], '_', $user));
        // Priority 1: User-specific environment variables
        $key = getenv("SAILTHRU_API_KEY_{$suffix}");
        $secret = getenv("SAILTHRU_API_SECRET_{$suffix}");
    }

    // Priority 2: Universal environment variables
    if (!$key || !$secret) {
        $key = getenv('SAILTHRU_API_KEY');
        $secret = getenv('SAILTHRU_API_SECRET');
    }

    // Priority 3: Direct command line credentials
    if (!$key || !$secret) {
        $key = get_arg('--key');
        $secret = get_arg('--secret');
    }

    if (!$key || !$secret) {
        echo "\n[ERROR] Sailthru API key or secret is not set.\n";
        if ($user !== null && $user !== '') {
            echo "Please set profile-specific environment variables:\n";
            echo "  SAILTHRU_API_KEY_{$suffix} and SAILTHRU_API_SECRET_{$suffix}\n";
            echo "Or ";
        }
        echo "set universal environment variables:\n";
        echo "  SAILTHRU_API_KEY and SAILTHRU_API_SECRET\n";
        echo "Or pass them via command line options:\n";
        echo "  --key <api_key> --secret <api_secret>\n\n";
        exit(1);
    }

    return new Sailthru_Client($key, $secret);
}

/**
 * Alias for userkey to maintain backwards compatibility with older scripts.
 *
 * @param string $acct Account / user profile name
 * @return Sailthru_Client
 */
function account($acct) {
    return userkey($acct);
}

/**
 * Convert a Base64 URL-safe send_id into an hexadecimal Object ID (e.g. for MongoDB).
 *
 * @param string $input base64url encoded send_id
 * @return string Hexadecimal object ID
 */
function send_to_object($input) {
    $id1 = base64_decode(strtr($input, '-_,', '+/='));
    if ($id1 === false) {
        return '';
    }
    return bin2hex($id1);
}

/**
 * Convert an hexadecimal Object ID into a Base64 URL-safe send_id.
 *
 * @param string $data Hexadecimal object ID
 * @return string base64url encoded send_id
 */
function object_to_send($data) {
    $send1 = hex2bin($data);
    if ($send1 === false) {
        return '';
    }
    return rtrim(strtr(base64_encode($send1), '+/', '-_'), '=');
}

/**
 * Automatically poll a job status and download its export file once completed.
 *
 * @param string $id Sailthru Job ID
 * @param Sailthru_Client $client Sailthru Client instance
 * @param string $pre File prefix for the downloaded export
 * @return string Filename of the downloaded export file
 */
function auto_download($id, $client, $pre) {
    $data = array('job_id' => $id);
    $get_status = $client->apiGet('job', $data);

    if (isset($get_status['error'])) {
        echo "\n**************************\n";
        print_r($get_status['errormsg']);
        echo "\n**************************\n";
        exit(1);
    } elseif (isset($get_status['expired'])) {
        echo "\n**************************\n";
        echo "File/Export has expired. Please re-run the job.";
        echo "\n**************************\n";
        exit(1);
    } else {
        $status = $get_status['status'];
    }

    $i = 1;
    while ($status != "completed") {
        echo "\n$i (in seconds)\n";
        echo "status: $status\n";

        $x = 0;
        while ($x < 6) {
            echo ".";
            $x++;
            sleep(1);
        }

        $i = $i + 6;
        $response = $client->apiGet('job', $data);
        if (isset($response['error'])) {
            echo "\nError checking status: " . $response['errormsg'] . "\n";
            exit(1);
        }
        $status = $response['status'];
    }

    echo "\nJob done - Exporting now\n";

    $url = $response['export_url'];
    $filename = $pre . "_" . $response['filename'];
    $filename = str_replace("/", ".", $filename);
    $path = $filename;

    echo "\nURL: $url \n";
    echo "\nFilename: $filename \n";
    echo "\nPath: $path \n";

    $file = fopen($url, "rb");
    $newf = null;
    if ($file) {
        $newf = fopen($filename, "wb");
        if ($newf) {
            while (!feof($file)) {
                fwrite($newf, fread($file, 1024 * 8), 1024 * 8);
            }
        }
    }

    if ($file) {
        fclose($file);
    }
    if ($newf) {
        fclose($newf);
    }

    return $filename;
}
