<?php
include __DIR__ . '/require.php';

$id = get_arg('--org');
if (!$id) {
    die("Error: Specify organization ID using --org <id>\n");
}
$response = curlWrap("/organizations/{$id}.json", null, "GET");
print_r($response);
echo "\n";
?>
