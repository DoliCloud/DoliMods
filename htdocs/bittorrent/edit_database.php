<?php
include "./pre.inc.php";
/**
 * @var Translate $langs
 * @var DoliDB $db
 */
require_once "funcsv2.php";

$tracker_url = $website_url . substr($_SERVER['REQUEST_URI'], 0, -15) . "announce.php";

llxHeader('', 'BitTorrent', $website_url.'/bittorrent/docs/help.html');

$form=new Form($db);

print_fiche_titre('Edit a torrent in database');
?>

This page allows you to edit torrents that are already in the database.  If you need to change other things about
the torrent please <a href="deleter.php">delete it</a> and add it again.

<?php

//connect to database
// The database connection used is $db, already opened by Dolibarr

//get filename from URL string
$filename = isset($_GET['filename']) ? $_GET['filename'] : null;

//if not edit database or filename set, display all torrents as links
if (!isset($_POST["editdatabase"]) && !isset($filename)) {
	?>
	<p><strong>Click on a file to edit it:</strong></p>
	<table border="0">
	<?php
	$query = "SELECT filename FROM ".$prefix."namemap ORDER BY filename ASC";
	$rows = $db->query($query) or die(errorMessage() . "Can't do SQL query - " . $db->lasterror() . "</p>");

	while ($data = $db->fetch_row($rows)) {
		echo "<tr><td><a href=\"" . $_SERVER["PHP_SELF"] . "?filename=" . rawurlencode($data[0]) . "\">" . $data[0] . "</a></td></tr>\n";
	}
	?>
	</table>
	<?php
}

if (isset($filename) && !isset($_POST["editdatabase"])) {
	$query = "SELECT info_hash,filename,url,pubDate FROM ".$prefix."namemap WHERE filename = '" . $db->escape($filename) . "'";
	$rows = $db->query($query) or die(errorMessage() . "Can't do SQL query - " . $db->lasterror() . "</p>");

	$data = $db->fetch_row($rows); //should be only one entry...
	if (!$data) die(errorMessage() . "Torrent not found.</p>");
	?>
	<form action="<?php echo $_SERVER["PHP_SELF"];?>" method="POST">
	<input type="hidden" name="token" value="<?php echo newToken(); ?>">
	<input type="hidden" name="editdatabase" value="1">
	<input type="hidden" name="<?php echo $data[0];?>" value="<?php echo $data[0];?>">
	<input type="hidden" name="<?php echo $data[0] . "_old_filename";?>" value="<?php echo dol_escape_htmltag($data[1]);?>">
	<table border="0">
	<tr><td><b>Info Hash: </b></td><td><?php echo $data[0];?></td></tr>
	<tr><td><b>Filename:</b></td><td><input type="text" name="<?php echo $data[0] . "_filename";?>" size="60" value="<?php echo dol_escape_htmltag($data[1]);?>"></td></tr>
	<tr><td><b>Publication Date:</b></td><td><input type="text" name="<?php echo $data[0] . "_pubDate";?>" size="60" value="<?php echo dol_escape_htmltag($data[3]);?>"></td></tr>
	<tr><td><hr></td><td><hr></td></tr>

	</table>
	<br>
	<input type="submit" value="<?php echo $langs->trans("Save"); ?>">
	</form>

	<?php
}

//write data to database
if (isset($_POST["editdatabase"])) {
	unset($_POST["token"]);	// The code after reads fields by position
	$temp_counter = (count($_POST)-1)/4;
	array_shift($_POST);

	for ($i = 0; $i < $temp_counter; $i++) {
		$temp_hash = htmlspecialchars(array_shift($_POST));
		$old_filename = dol_sanitizeFileName(array_shift($_POST));
		$temp_filename = array_shift($_POST);
		$temp_filename = Ltrim($temp_filename);
		$temp_filename = dol_sanitizeFileName(htmlspecialchars_decode(rtrim($temp_filename)));
		$temp_pubDate = htmlspecialchars(array_shift($_POST));
		$query = "UPDATE ".$prefix."namemap SET filename=\"".$db->escape($temp_filename)."\", pubDate=\"".$db->escape($temp_pubDate)."\" WHERE info_hash=\"".$db->escape($temp_hash)."\"";
		$db->query($query) or die(errorMessage() . "Can't do SQL query - " . $db->lasterror() . "</p>");
		//if filename changes, rename .torrent
		if ($old_filename != $temp_filename)
			rename(DOL_DATA_ROOT."/bittorrent/torrents/" . $old_filename . ".torrent", DOL_DATA_ROOT."/bittorrent/torrents/" . $temp_filename . ".torrent");
	}

	//run RSS generator
	require_once "rss_generator.php";

	echo "<br><p class=\"success\">The database was edited successfully!</p>\n";
}

?>
<br>
<br>
<a href="admin.php"><img src="images/admin.png" border="0" class="icon" alt="Admin Page" title="Admin Page" /></a><a href="admin.php">Return to Admin Page</a>

<?php
llxFooter();
?>
