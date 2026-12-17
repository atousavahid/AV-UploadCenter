<?php
http_response_code(403);
header('Content-Type: text/plain; charset=utf-8');
die('403 Forbidden — direct access to stored files is not allowed. Use the /download.php link instead.');
