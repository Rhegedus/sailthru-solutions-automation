<?php
include __DIR__ . '/require.php';

$id = get_arg('--user');
if (!$id) {
    die("Error: Specify user ID using --user <id>\n");
}
$response = curlWrap("/users/{$id}.json", null, "GET");
var_dump($response);
echo "\n";
?>
