<?php

$text = 'Visit: https://site1.com https://site2.com https://site3.com https://site4.com https://site5.com https://site6.com https://site7.com';
preg_match_all('/https?:\/\/[^\s]+/i', $text, $matches);
echo 'Link count: ' . count($matches[0]) . PHP_EOL;
print_r($matches[0]);
