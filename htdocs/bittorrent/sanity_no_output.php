<?php
include "./pre.inc.php";
/**
 * @var DoliDB $db
 */
require_once "funcsv2.php";

$summaryupdate = array();

// Non-persistent: we lock tables!
// The database connection used is $db, already opened by Dolibarr


$locking = true;
quickQuery("LOCK TABLES ".$prefix."summary WRITE, ".$prefix."namemap READ");

$results = $db->query("SELECT ".$prefix."summary.info_hash, seeds, leechers, dlbytes, ".$prefix."namemap.filename FROM ".$prefix."summary LEFT JOIN ".$prefix."namemap ON ".$prefix."summary.info_hash = ".$prefix."namemap.info_hash");

$i = 0;

while ($row = $db->fetch_row($results)) {
	$writeout = "row" . $i % 2;
	list($hash, $seeders, $leechers, $bytes, $filename) = $row;
	// @phpstan-ignore if.alwaysTrue (switch kept to disable the locking by hand)
	if ($locking) {
		//peercaching ALWAYS on
		quickQuery("LOCK TABLES ".$prefix."x$hash WRITE, ".$prefix."y$hash WRITE, ".$prefix."summary WRITE");
	}
	$results2 = $db->query("SELECT status, COUNT(status) FROM ".$prefix."x$hash GROUP BY status");

	if (!$results2) {
		//unable to process
		quickQuery("UNLOCK TABLES");
		continue;
	}

	$counts = array();
	while ($row = $db->fetch_row($results2))
		$counts[$row[0]] = $row[1];
	if (!isset($counts["leecher"]))
		$counts["leecher"] = 0;
	if (!isset($counts["seeder"]))
		$counts["seeder"] = 0;

	if ($counts["leecher"] != $leechers)
		quickQuery("UPDATE ".$prefix."summary SET leechers=".$counts["leecher"]." WHERE info_hash=\"$hash\"");

	if ($counts["seeder"] != $seeders)
		quickQuery("UPDATE ".$prefix."summary SET seeds=".$counts["seeder"]." WHERE info_hash=\"$hash\"");

	if ($counts["leecher"] == 0) {
		//If there are no leechers, set the speed to zero
		quickQuery("UPDATE ".$prefix."summary set speed=0 WHERE info_hash=\"$hash\"");
	}


	if ($bytes < 0)
		quickQuery("UPDATE ".$prefix."summary SET dlbytes=0 WHERE info_hash=\"$hash\"");

	myTrashCollector($hash, $report_interval, time(), $writeout);

	$result = $db->query("SELECT ".$prefix."x$hash.sequence FROM ".$prefix."x$hash LEFT JOIN ".$prefix."y$hash ON ".$prefix."x$hash.sequence = ".$prefix."y$hash.sequence WHERE ".$prefix."y$hash.sequence IS NULL") or die(errorMessage() . "" . $db->lasterror() . "</p>");
	if ($db->num_rows($result) > 0) {
		$row = array();

		while ($data = $db->fetch_row($result))
				$row[] = "sequence=\"{$data[0]}\"";
		$where = implode(" OR ", $row);
		$query = $db->query("SELECT * FROM ".$prefix."x$hash WHERE $where");

		while ($row = $db->fetch_array($query)) {
			addPeerCache($hash, $row["sequence"], $row["ip"], $row["port"], $row["peer_id"]);
		}
	}

	$result = $db->query("SELECT ".$prefix."y$hash.sequence FROM ".$prefix."y$hash LEFT JOIN ".$prefix."x$hash ON ".$prefix."y$hash.sequence = ".$prefix."x$hash.sequence WHERE ".$prefix."x$hash.sequence IS NULL");
	if ($db->num_rows($result) > 0) {
		$row = array();

		while ($data = $db->fetch_row($result))
			$row[] = "sequence=\"{$data[0]}\"";
		$where = implode(" OR ", $row);
		$query = $db->query("DELETE FROM ".$prefix."y$hash WHERE $where");
	}


	$i ++;

	quickQuery("UNLOCK TABLES");

	//Repair tables, is this necessary?  Sometimes the tables crash...
	//Can't repair table if locked?
	//quickQuery("REPAIR Table x$hash");
	//quickQuery("REPAIR Table y$hash");

	// Finally, it's time to do stuff to the summary table.
	if (!empty($summaryupdate)) {
		$stuff = "";
		foreach ($summaryupdate as $column => $value) {
			$stuff .= ', '.$column. ($value[1] ? "=" : "=$column+") . $value[0];
		}
		$db->query("UPDATE ".$prefix."summary SET ".substr($stuff, 1)." WHERE info_hash=\"$hash\"");
		$summaryupdate = array();
	}
}
// The connection is shared with Dolibarr, so never let tables locked (case of no torrent)
quickQuery("UNLOCK TABLES");


/**
 * Remove lost peers of a torrent and update its last cycle
 *
 * @param 	string	$hash		Info hash of the torrent
 * @param 	int		$timeout	Peer timeout
 * @param 	int		$now		Current timestamp
 * @param 	string	$writeout	CSS row class
 * @return	void
 */
function myTrashCollector($hash, $timeout, $now, $writeout)
{
	global $prefix;

	$peers = loadLostPeers($hash, $timeout);
	for ($i=0; $i < $peers["size"]; $i++)
			killPeer($peers[$i]["peer_id"], $hash, $peers[$i]["bytes"], $peers[$i]);
	quickQuery("UPDATE ".$prefix."summary SET lastcycle='$now' WHERE info_hash='$hash'");
}
