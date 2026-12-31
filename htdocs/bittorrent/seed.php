<?php
//Used for HTTP seeding
//Requires information in torrent file for client to use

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

header("Content-Type: text/plain");


dol_syslog("Seed.php called");

//error_log("One");
if (!isset($_GET["info_hash"]) || !isset($_GET["piece"]))
	reject("400 Bad Request");

$info_hash=is_string($_GET["info_hash"]) ? $_GET["info_hash"] : "";

$piece = $_GET["piece"];
//error_log("Two");

if (!is_numeric($piece) || strlen($info_hash) != 20)
	reject("400 Bad Request");

$info_hash = bin2hex($info_hash);
$piece = (int) $piece;

//error_log("Info hash=$info_hash, piece number=$piece");


//change from KB to bytes
$max_upload_rate = $GLOBALS["max_upload_rate"] * 1024;

/**
 * Attempts to acquire a lock by name.
 * Returns true on success, false on failure
 *
 * @param 	string	$hash	Info hash of the torrent
 * @param 	int		$time	Timeout to get the lock
 * @return	bool
 */
function Lock($hash, $time = 0)
{
	global $db;

	$results = $db->query("SELECT GET_LOCK('$hash', $time)");
	$string = $db->fetch_row($results);
	if ($string && $string[0] == 1) {
		//error_log("Got lock $hash");
		return true;
	}
	//error_log("Failed to lock $hash");
	return false;
}

/**
 * Releases a lock. Ignores errors.
 *
 * @param 	string	$hash	Info hash of the torrent
 * @return	void
 */
function Unlock($hash)
{
		global $db;

		$db->query("SELECT RELEASE_LOCK('$hash')");
}

/**
 * Reject the request: send an HTTP error header and a message, then stop
 *
 * @param 	string	$error	HTTP error string
 * @param 	int|string	$message	Message to send
 * @return	void
 */
function reject($error = "503 Service Temporarily Unavailable", $message = "")
{
	header("HTTP/1.0 $error");
	echo $message;
	die;
}

if (empty($db) || !$db->connected || !$db->database_selected)
	reject("500 Internal Server Error");

if (!Lock("WebSeedLock", 2))
	reject();

$result = $db->query("SELECT (UNIX_TIMESTAMP() - started) FROM ".$prefix."speedlimit");
$row = $db->fetch_row($result);

// If nothing has happened for a little while, do NOT
// let that average enable massive bursts.
if ($row && $row[0] > 180)
	$db->query("UPDATE ".$prefix."speedlimit SET started=UNIX_TIMESTAMP()-1, total_uploaded=total_uploaded+uploaded, uploaded=0");

$result = $db->query("SELECT uploaded / (UNIX_TIMESTAMP() - started) FROM ".$prefix."speedlimit");
$row = $db->fetch_row($result);

if ($row && (float) ($row[0]) > $max_upload_rate) {
	$result = $db->query("SELECT (uploaded/". $max_upload_rate . "+started) - UNIX_TIMESTAMP() FROM ".$prefix."speedlimit");
	$row = $db->fetch_row($result);
	reject("503 Service Temporarily Unavailable", (int) $row[0] + mt_rand(1, 30));
}

$result = $db->query("SELECT seeds FROM ".$prefix."summary WHERE info_hash=\"$info_hash\"");
if ($result) {
	//error_log("Doing PHPBT check");
	$row = $db->fetch_array($result);
	if ($row && $row["seeds"] > 5) { //if there are seeds available, don't use HTTP seeding
		dol_syslog("Seed.php There is more than 5 seeds availables. Don't use HTTP");
		reject();
	}
}
if (!$result || $db->num_rows($result) == 0) { //hash isn't even in database!
	//reject em!
	reject();
}

Unlock("WebSeedLock");

// Max uploads check
for ($lockno=0; $lockno < $GLOBALS["max_uploads"]; $lockno++)
	if (Lock("WebSeed--$lockno", 0))
		break;
//error_log("Lockno=$lockno");
if ($lockno == $GLOBALS["max_uploads"])
	reject();


// Get to work!
$result = $db->query("SELECT ".$prefix."summary.piecelength, ".$prefix."summary.numpieces FROM ".$prefix."summary WHERE info_hash=\"$info_hash\"");
if (!$result)
	reject("500 Internal Server Error");

$config = $db->fetch_array($result);
if (!$config)
	reject("403 Forbidden");

$result = $db->query("SELECT * FROM ".$prefix."webseedfiles WHERE info_hash=\"$info_hash\" ORDER BY fileorder");

if ($config["numpieces"] < $piece || $piece < 0)
	reject("400 Bad Request");


// Data to return, and accounting.
$xmit = "";
$xmitbytes = 0;

while ($row = $db->fetch_array($result)) {
	dol_syslog("Seed.php Loop on each seed");

	if (!($piece >= $row["startpiece"] && $piece <= $row["endpiece"]))
		continue;

	$offset = ($row["startpiece"] == $piece) ? 0 : (($piece - $row["startpiece"])*$config["piecelength"] - $row["startpieceoffset"]);
	$fd = fopen($row["filename"], "rb") or reject("500 Internal Server Error");
	if (fseek($fd, $offset) != 0)
		reject("500 Internal Server Error");
	$data = fread($fd, $config["piecelength"]-$xmitbytes);
	if ($data === false)
		reject("500 Internal Server Error");
	$xmit .= $data;
	$xmitbytes += strlen($data);
	if ($xmitbytes == $config["piecelength"])
		break;
	fclose($fd);
}


// Header is most likely already: 200 Ok

//error_log("Send length: $xmitbytes == ".strlen($xmit));

if (isset($_GET["ranges"])) {
	$myxmit = "";
	$ranges = explode(",", $_GET["ranges"]);
	foreach ($ranges as $blocks) {
		$startstop = explode("-", $blocks);
		if (!isset($startstop[1]) || !is_numeric($startstop[0]) || !is_numeric($startstop[1]))
			reject("400 Bad Request");
		if (isset($startstop[2]))
			reject("400 Bad Request");
		$start = (int) $startstop[0];
		$stop = (int) $startstop[1];
		if ($start > $stop)
			reject("400 Bad Request");
		$myxmit .= substr($xmit, $start, $stop-$start+1);
	}
	header("Content-Length: ".strlen($myxmit));
	$db->query("UPDATE ".$prefix."speedlimit SET uploaded=uploaded+".strlen($myxmit));
	echo $myxmit;
} else {
	$db->query("UPDATE ".$prefix."speedlimit SET uploaded=uploaded+$xmitbytes");
	header("Content-Length: $xmitbytes");
	echo $xmit;
}

Unlock("WebSeed--$lockno");
exit;
