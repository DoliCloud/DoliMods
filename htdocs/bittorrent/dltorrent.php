<?php

// Load Dolibarr environment
$res=0;
// Try master.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if ($i > 0 && file_exists(substr($tmp, 0, ($i+1))."/master.inc.php")) $res=@include substr($tmp, 0, ($i+1))."/master.inc.php";
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/master.inc.php")) $res=@include dirname(substr($tmp, 0, ($i+1)))."/master.inc.php";
// Try master.inc.php using relative path
if (! $res && file_exists("../master.inc.php")) $res=@include "../master.inc.php";
if (! $res && file_exists("../../master.inc.php")) $res=@include "../../master.inc.php";
if (! $res) die("Include of master fails");
/**
 * @var DoliDB $db
 */

require_once "config.php";


//if hash isn't of length 40, don't even bother connecting to database
if (empty($_GET['hash']) || !is_string($_GET['hash']) || !preg_match('/^[0-9a-f]{40}$/i', $_GET['hash'])) {
	header("Location: index.php");
	exit();
}

require_once "funcsv2.php"; //required for errorMessage()


//connect to database and turn hash value into a filename
// The database connection used is $db, already opened by Dolibarr
$query = "SELECT filename FROM ".$prefix."namemap WHERE info_hash = '" . $_GET['hash'] . "'";
$results = $db->query($query) or die(errorMessage() . "Can't do SQL query - " . $db->lasterror() . "</p>");
$row = $db->fetch_row($results);

if (!$row || $row[0] == null) {
	//hash doesn't exist in database, error out
	header("Location: index.php");
	exit();
} else $filename = $row[0];



if (!file_exists(DOL_DATA_ROOT."/bittorrent/torrents/" . $filename . ".torrent")) {
	header("Location: index.php");
	exit();
}

$stat = stat(DOL_DATA_ROOT."/bittorrent/torrents/" . $filename . ".torrent");
header("Content-Type: application/x-bittorrent");
header("Content-Length: " . $stat[7]);
header("Last-Modified: " . gmdate("D, d M Y H:i:s", $stat[9]) . " GMT");
header("Content-Disposition: attachment; filename=\"" . $filename . ".torrent\"");
header('Pragma: no-cache');
header('Cache-Control: no-cache, no-store, must-revalidate');
readfile(DOL_DATA_ROOT."/bittorrent/torrents/" . $filename . ".torrent");
