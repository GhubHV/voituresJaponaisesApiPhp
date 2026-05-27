<?php

$db_user = 'dbu5687572';
$db_password = 'DakT}jQ7mCaC@N,295gmy2';
$db_name = 'mysql:dbname=dbs13281108;host=db5016327783.hosting-data.io;charset=utf8mb4';

$db = new PDO($db_name, $db_user, $db_password);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);

define('APP_NAME', 'voituresJaponaises');