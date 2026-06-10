<?php

/**
 * Solutions Engineering Toolkit - Zendesk Orchestration
 *
 * GetTicket: Fetches a single Zendesk ticket by ID and prints formatted metadata
 * to the CLI, automatically resolving the target Zendesk agent portal URL.
 *
 * CLI Example: php GetTicket.php --ticket 12345
 */

include __DIR__ . '/require.php';

$ticket = get_arg('--ticket');
if (!$ticket) {
    die("Error: Specify ticket ID using --ticket <id>\n");
}

$response = curlWrap("/tickets/{$ticket}.json", null, "GET");

if (isset($response->error) || !isset($response->ticket)) {
    echo "Error fetching ticket: ";
    print_r($response);
    exit(1);
}

$ticketurl = substr($response->ticket->url, 0, strlen($response->ticket->url)-5);
$from = isset($response->ticket->via->source->from->name) ? $response->ticket->via->source->from->name : 'Unknown';
$from_email = isset($response->ticket->via->source->from->address) ? $response->ticket->via->source->from->address : 'Unknown';
$ticketid = substr($ticketurl, strrpos($ticketurl, "/")+1);
$subject = $response->ticket->subject;
$priority = isset($response->ticket->priority) ? $response->ticket->priority : 'None';
$status = $response->ticket->status;

// Parse the subdomain dynamically from ZDURL
$parsed_url = parse_url(ZDURL);
$host = isset($parsed_url['host']) ? $parsed_url['host'] : 'example.zendesk.com';

echo "\n\n\n";
echo "Ticket URL:          https://{$host}/agent/#/tickets/$ticketid\n";
echo "Ticket submitted by: $from\n";
echo "Email address:       $from_email\n";
echo "Ticket Number:       $ticketid\n";
echo "Ticket Subject:      $subject\n";
echo "Ticket Priority:     $priority\n";
echo "Ticket Status:       $status\n";
echo "\n\n\n";
?>
