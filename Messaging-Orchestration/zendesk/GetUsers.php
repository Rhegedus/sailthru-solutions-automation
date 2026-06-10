<?php
include __DIR__ . '/require.php';

$response = curlWrap("/users.json?role[]=agent&role[]=admin", null, "GET");
print_r($response);
echo "\n";
?>
