<?php

include "./pre.inc.php";
/**
 * @var string $dolibarr_main_url_root
 * @var DoliDB $db
 */
require_once "funcsv2.php";

$tracker_url = $website_url . substr($_SERVER['REQUEST_URI'], 0, -15) . "announce.php";

llxHeader('', 'BitTorrent', $website_url.'/bittorrent/docs/help.html');

$form=new Form($db);

print_fiche_titre('Batch Upload Torrents');


if (isset($_FILES["zipfile"]["tmp_name"]) && $_FILES["zipfile"]["error"] != 4) { //4 corresponds to the error no file uploaded
	?>
	<a href="admin.php"><img src="images/admin.png" border="0" class="icon" alt="Admin Page" title="Admin Page" /></a><a href="admin.php">Return to Admin Page</a>
	<br><br>
	<?php

	$urlwithouturlroot = preg_replace('/'.preg_quote(DOL_URL_ROOT, '/').'$/i', '', $dolibarr_main_url_root);
	$tracker_url = $urlwithouturlroot . dol_buildpath('/bittorrent/announce.php', 1);
	$tracker_url_http  = preg_replace('/^https:/', 'http:', $tracker_url);
	$tracker_url_https = preg_replace('/^http:/', 'https:', $tracker_url);


	$zip = new ZipArchive();
	if ($zip->open($_FILES["zipfile"]["tmp_name"]) === true) {
		// The database connection used is $db, already opened by Dolibarr

		$url = "";
		for ($zip_index = 0; $zip_index < $zip->numFiles; $zip_index++) {
			$zip_entry_name = $zip->getNameIndex($zip_index);
			echo "Name: " . dol_escape_htmltag($zip_entry_name) . "<br>\n";
			if (substr($zip_entry_name, -8) == ".torrent") {
				$error_status = true;
				//read in file from zip
				$buffer = $zip->getFromIndex($zip_index);
				if ($buffer !== false) {
					//go through each torrent file and add it if possible
					require_once "BDecode.php";
					require_once "BEncode.php";

					$array = BDecode($buffer);
					if (!$array) {
						echo errorMessage() . "Error: The parser was unable to load this torrent.</p>\n";
						continue;
					}
					if (strtolower($array["announce"]) != $tracker_url_http && strtolower($array["announce"]) != $tracker_url_https) {
						echo errorMessage() . "Error: The tracker announce URL in .torrent (".dol_escape_htmltag($array["announce"]).") does not match this tracker (".$tracker_url.")<br>Please re-create and re-upload the torrent.</p>\n";
						$error_status = false;
					}
					if (function_exists("sha1"))
						$hash = @sha1(BEncode($array["info"]));
					else {
						echo errorMessage() . "Error: It looks like you do not have a hash function available, this will not work.</p>\n";
						$error_status = false;
					}

					//figure out total size of all files in torrent, needed for insertion into database
					$info = $array["info"];
					$total_size = 0;
					if (isset($info["files"])) {
						foreach ($info["files"] as $file) {
							$total_size = $total_size + $file["length"];
						}
					} else {
						$total_size = $info["length"];
					}

					//Validate torrent file, make sure everything is correct
					$filename = $array["info"]["name"];
					$filename = dol_sanitizeFileName(clean($filename));	// Name is used to build the path of the file

					if ((strlen($hash) != 40) || !verifyHash($hash)) {
						echo errorMessage() . "Error: Info hash must be exactly 40 hex bytes.</p>\n";
						$error_status = false;
					}


					if ($error_status == true) {
						$query = "INSERT INTO " . $prefix . "namemap (info_hash, filename, url, size, pubDate) VALUES (\"$hash\", \"".$db->escape($filename)."\", \"$url\", \"$total_size\", \"" . date('D, j M Y h:i:s') . "\")";
						$status = makeTorrent($hash, true);
						quickQuery($query);
						if ($status == true) {
							//create torrent file in folder, at this point we assume it's valid
							if (!$handle = fopen(DOL_DATA_ROOT."/bittorrent/torrents/" . $filename . ".torrent", 'w')) {
								echo errorMessage() . "Error: Can't write to file.</p>\n";
								break;
							}
							//populate file with contents
							if (fwrite($handle, $buffer) === false) {
								echo errorMessage() . "Error: Can't write to file.</p>\n";
								break;
							}
							fclose($handle);
							//make torrent file readable by all
							chmod(DOL_DATA_ROOT."/bittorrent/torrents/" . $filename . ".torrent", 0644);
							echo "<p class=\"success\">Torrent was added successfully.</p>\n";
						} else {
							echo errorMessage() . "There were some errors. Check if this torrent has been added previously.</p>\n";
						}
					}
				}
			} else echo errorMessage() . "Unable to add torrent, it doesn't end in .torrent</p>\n";

			echo "<br>";
		}
		$zip->close();
	}

	//finished reading zip file

	//run RSS generator because we have new torrents in database
	require_once "rss_generator.php";
} else {
	//display upload box
	?>
	<p>This page lets you upload a zip file containing multiple torrents and add them into the database.  The
	zip file cannot have any folders in it.  This requires that you are running PHP with compiled zip support.
	If you are unsure, check with your system administrator or phpinfo().  Any torrents that already exist in
	the database will be skipped.  If you want to use HTTP seeding you'll need to add this feature to the torrent
	files before you zip and upload the file.  If you are uploading a very large zip file this may take some time...</p>

	<?php
	if (class_exists('ZipArchive')) {
		?>
		<form enctype="multipart/form-data" action="<?php echo $_SERVER["PHP_SELF"];?>" method="post">
		<input type="hidden" name="token" value="<?php echo newToken(); ?>">
		<b>Zip File:</b><input type="file" name="zipfile" size="50"/>
		<input type="submit" value="Upload ZIP File" class="button" />
		</form>
		<?php
	} else echo errorMessage() . "Error: It looks like you don't have ZIP support compiled into PHP.</p>\n";
}

?>

<br>
<br>
<a href="admin.php"><img src="images/admin.png" border="0" class="icon" alt="Admin Page" title="Admin Page" /></a><a href="admin.php">Return to Admin Page</a>

<?php
llxFooter();
?>
