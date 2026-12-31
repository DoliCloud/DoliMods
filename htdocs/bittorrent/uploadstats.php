<?php

include "./pre.inc.php";
/**
 * @var DoliDB $db
 */
require_once "funcsv2.php";

$tracker_url = $website_url . substr($_SERVER['REQUEST_URI'], 0, -15) . "announce.php";

llxHeader('', 'BitTorrent', $website_url.'/bittorrent/docs/help.html');

$form=new Form($db);

print_fiche_titre('Upload statistics');

?>

This may be wildly inaccurate because when torrents are deleted, the bittorrent traffic is removed yet the HTTP traffic stays the same.<br>

<?php
// The database connection used is $db, already opened by Dolibarr

$query = "SELECT SUM(".$prefix."summary.dlbytes) FROM ".$prefix."summary";
$results = $db->query($query) or die(errorMessage() . "Can't do SQL query - " . $db->lasterror() . "</p>");
$data = $db->fetch_row($results);
if ($data[0] == null)
	$btuploaded = 0;
else $btuploaded = $data[0];

$query = "SELECT total_uploaded FROM ".$prefix."speedlimit";
$results = $db->query($query) or die(errorMessage() . "Can't do SQL query - " . $db->lasterror() . "</p>");
$data = $db->fetch_row($results);
$httpuploaded = $data ? $data[0] : 0;
?>
<br>
<center>
<table>
<tr><th>HTTP Seeding Uploaded<span class="notice">*</span></th>
<th>Bittorrent P2P Seeding Uploaded</th></tr>
<tr>
<td align="center">
<?php
echo bytesToString($httpuploaded);
?>
</td>
<td align="center">
<?php
echo bytesToString($btuploaded);
?>
</td>
</tr>
<tr>
<td align="center">
<?php
if ($httpuploaded + $btuploaded != 0)
	echo round(($httpuploaded / ($httpuploaded + $btuploaded))*100, 2) . "%";
else echo "0%";
?>
</td>
<td align="center">
<?php
if ($httpuploaded + $btuploaded != 0)
	echo round(($btuploaded / ($httpuploaded + $btuploaded))*100, 2) . "%";
else echo "0%";
?>
</td>
</tr>
</table>
</center>
<p align="center">
<?php
echo "Total Uploaded: " . bytesToString($httpuploaded + $btuploaded);
?>
</p>
<br>
<span class="notice">* - This does not include the GetRight HTTP seeding format which links directly to files.</span>
<br><br>
<a href="admin.php"><img src="images/admin.png" border="0" class="icon" alt="Admin Page" title="Admin Page" /></a><a href="admin.php">Return to Admin Page</a>

<?php
llxFooter();
?>
