<?php
include __DIR__ . '/require.php';

$response = curlWrap("/tickets/recent.json", null, "GET");
print_r($response);
echo "\n";
?>
