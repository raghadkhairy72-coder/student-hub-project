<?php
// Sends the resources table as XML
require 'db.php';
$rows = db()->query('SELECT category, title, description, url FROM resources ORDER BY id');
header('Content-Type: application/xml; charset=utf-8');
$xml = new SimpleXMLElement('<resources/>');
foreach ($rows as $row) {
    $node = $xml->addChild('resource');
    foreach ($row as $key => $value) $node->addChild($key, htmlspecialchars($value, ENT_XML1));
}
echo $xml->asXML();
