<?php
include __DIR__ . '/require.php';

$url_admin = '/users.json?role=admin';
$url_staff = '/users.json?permission_set=1178506';

$agents = array();

$response_admin = curlWrap($url_admin, null, "GET");

if (isset($response_admin->users)) {
    foreach ($response_admin->users as $x) {
        $name = $x->name;
        $id = $x->id;
        $agents[$name] = $id;
    }
}

$response_staff = curlWrap($url_staff, null, "GET");

if (isset($response_staff->users)) {
    foreach ($response_staff->users as $x) {
        $name = $x->name;
        $id = $x->id;
        $agents[$name] = $id;
    }
}

print_r($agents);

foreach ($agents as $x => $y) {
    $url_articles = '/help_center/users/' . $y . '/articles.json?per_page=100';
    $articles = curlWrap($url_articles, null, "GET");
 
    $total = isset($articles->count) ? $articles->count : 0;

    echo "\nArticles written by $x: " . $total;
}

echo "\n\n";
?>
