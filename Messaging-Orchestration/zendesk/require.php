<?php

/**
 * Solutions Engineering Toolkit - Zendesk Orchestration
 *
 * Provides a curl wrapper for the Zendesk REST API v2, using dynamic environment loaders
 * for credentials.
 */

// Define Zendesk Configuration constants from environment variables
define("ZDAPIKEY", getenv('ZENDESK_API_KEY') ?: "sandbox-api-key");
define("ZDUSER", getenv('ZENDESK_USER') ?: "user@example.com");
define("ZDURL", getenv('ZENDESK_URL') ?: "https://example.zendesk.com/api/v2");

/**
 * Parse arguments from the global command-line argv array.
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
 * Helper curl wrapper to make Zendesk API calls.
 *
 * @param string $url Endpoint suffix
 * @param string|null $json JSON string payload
 * @param string $action HTTP Verb (GET, POST, PUT, DELETE)
 * @return mixed Decoded JSON response
 */
function curlWrap($url, $json, $action) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
    curl_setopt($ch, CURLOPT_URL, ZDURL . $url);
    curl_setopt($ch, CURLOPT_USERPWD, ZDUSER . "/token:" . ZDAPIKEY);
    
    switch ($action) {
        case "POST":
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            break;
        case "GET":
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
            break;
        case "PUT":
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            break;
        case "DELETE":
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
            break;
        default:
            break;
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-type: application/json'));
    curl_setopt($ch, CURLOPT_USERAGENT, "MozillaXYZ/1.0");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $output = curl_exec($ch);
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        curl_close($ch);
        return (object) array('error' => 'curl_error', 'errormsg' => $error_msg);
    }
    
    curl_close($ch);
    $decoded = json_decode($output);
    return $decoded;
}
?>
