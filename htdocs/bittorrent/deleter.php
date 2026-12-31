<?php
include "./pre.inc.php";
/**
 * @var DoliDB $db
 */
require_once "funcsv2.php";

$tracker_url = $website_url . substr($_SERVER['REQUEST_URI'], 0, -15) . "announce.php";

llxHeader('', 'BitTorrent', $website_url.'/bittorrent/docs/help.html');

$form=new Form($db);

?>

<form action="<?php echo $_SERVER["PHP_SELF"];?>"  method="POST">
<input type="hidden" name="token" value="<?php echo newToken(); ?>">
<?php
require_once "funcsv2.php";

// check database user
if (isset($dbuser) && isset($dbpass)) {
	// The database connection used is $db, already opened by Dolibarr

	foreach ($_POST as $left => $right) {
		if (strlen($left) == 41) {
			if (!is_numeric($right) || !verifyHash(substr($left, 1)))
				continue;
			$hash = substr($left, 1);
			//delete torrent file
			$query = "SELECT filename FROM ".$prefix."namemap WHERE info_hash =\"$hash\"";
			$delete_file = $db->query($query) or die(errorMessage() . "Can't do SQL query - " . $db->lasterror() . "</p>");
			$delete = $db->fetch_row($delete_file);
			if ($delete && $delete[0] != "" && file_exists(DOL_DATA_ROOT."/bittorrent/torrents/" . $delete[0] . ".torrent"))
				unlink(DOL_DATA_ROOT."/bittorrent/torrents/" . $delete[0] . ".torrent");
			//continue deleting information in database
			$db->query("DELETE FROM " . $prefix . "summary WHERE info_hash=\"$hash\"");
			$db->query("DELETE FROM " . $prefix . "namemap WHERE info_hash=\"$hash\"");
			$db->query("DELETE FROM " . $prefix . "timestamps WHERE info_hash=\"$hash\"");
			$db->query("DELETE FROM " . $prefix . "webseedfiles WHERE info_hash=\"$hash\"");
			$db->query("DROP TABLE " . $prefix . "y$hash");
			$db->query("DROP TABLE " . $prefix . "x$hash");
			//optimize tables, good after major changes have been made to database
			$db->query("OPTIMIZE TABLE " . $prefix . "summary");
			$db->query("OPTIMIZE TABLE " . $prefix . "namemap");
			$db->query("OPTIMIZE TABLE " . $prefix . "timestamps");
			//run RSS generator
			require_once "rss_generator.php";
		}
	}
} else {
	// The database connection used is $db, already opened by Dolibarr
	$GLOBALS["maydelete"] = false;
}

print_fiche_titre('Delete torrent(s) from database');
?>
<table class="torrentlist" cellspacing="1">
<tr>
	<th>Name/Info Hash</th>
	<th>File Size</th>
	<th>Seeders</th>
	<th>Leechers</th>
	<th>Completed D/Ls</th>
	<th>Bytes Transferred</th>
	<th>Delete?</th>
</tr>
<?php

$results = $db->query("SELECT ".$prefix."summary.info_hash, ".$prefix."namemap.size, ".$prefix."summary.seeds, ".$prefix."summary.leechers, format(".$prefix."summary.finished,0), format(".$prefix."summary.dlbytes/1073741824,3), ".$prefix."namemap.filename FROM ".$prefix."summary LEFT JOIN ".$prefix."namemap ON ".$prefix."summary.info_hash = ".$prefix."namemap.info_hash ORDER BY ".$prefix."namemap.filename") or die(errorMessage() . "" . $db->lasterror() . "</p>");

$i = 0;

while ($data = $db->fetch_row($results)) {
	$writeout = "row" . $i % 2;
	$hash = $data[0];
	if (is_null($data[6]))
		$data[6] = $data[0];
	if (strlen($data[6]) == 0)
		$data[6] = $data[0];

	echo "<tr class=\"$writeout\">\n";
	echo "\t<td>".$data[6]."</td>\n";
	echo "\t<td>".bytesToString($data[1])."</td>\n";
	for ($j=2; $j < 5; $j++)
		echo "\t<td class=\"center\">$data[$j]</td>\n";
	echo "\t<td class=\"center\">$data[5] GB</td>\n";

	echo "\t<td class=\"center\"><input type=\"checkbox\" name=\"x$hash\" value=\"$i\" onclick=\"selectRow(this);\"/></td>\n";
	echo "</tr>\n";
	$i++;
}

?>
</table>

<br>
<font class="warning">Warning: there is no confirmation for deleting files. Clicking this button is final.</font>
<p class="center"><input type="submit" value="Delete" class="button"/></p>
</form>
<a href="admin.php"><img src="images/admin.png" border="0" class="icon" alt="Admin Page" title="Admin Page" /></a><a href="admin.php">Return to Admin Page</a>

<?php
llxFooter();
?>
