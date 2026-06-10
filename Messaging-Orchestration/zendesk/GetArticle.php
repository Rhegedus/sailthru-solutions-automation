<?php
include __DIR__ . '/require.php';

$id = get_arg('--article');
if (!$id) {
    die("Error: Specify article ID using --article <id>\n");
}
$response = curlWrap("/help_center/articles/{$id}.json", null, "GET");
print_r($response);
echo "\n";
?>
