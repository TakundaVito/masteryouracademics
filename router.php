<?php
// Development server router. Apache uses .htaccess in production.
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if(str_starts_with($path,'/_app')){http_response_code(403);exit;}
if($path!=='/'&&is_file(__DIR__.$path))return false;
require __DIR__.'/index.php';
