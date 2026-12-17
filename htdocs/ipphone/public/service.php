<?php
/* Copyright (C) 2008-2012 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2008      Eric Seigne          <eric.seigne@ryxeo.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *	\file       htdocs/ipphone/public/service.php
 *  \ingroup    ipphone
 *	\brief      Return list of record for a SIP phone
 *				You configure your phones to call URL
 *				http://mydolibarr/ipphone/public/service.php?search=...
 */

if (!defined('NOLOGIN')) {
	define("NOLOGIN", 1); // This means this output page does not require to be logged.
}
if (!defined('NOCSRFCHECK')) {
	define("NOCSRFCHECK", 1); // We accept to go on this page from external web site.
}
if (!defined('NOBROWSERNOTIF')) {
	define('NOBROWSERNOTIF', '1');
}

// This is a wrapper, so the header is blank
/**
 * Header function
 *
 * @return	void
 */
function llxHeaderVierge()
{
	top_htmlhead(''); // Show html headers
}
/**
 * Footer function
 *
 * @return	void
 */
function llxFooterVierge()
{
	print '';
}


// Load Dolibarr environment
$res=0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res=@include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) $res=@include substr($tmp, 0, ($i+1))."/main.inc.php";
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php")) $res=@include dirname(substr($tmp, 0, ($i+1)))."/main.inc.php";
// Try main.inc.php using relative path
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
if (! $res) die("Include of main fails");
/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

$search = GETPOST("search", 'alphanohtml');      	// search criteria
$key = GETPOST("key", 'alpha');           		// security key
$type = GETPOST("type", 'aZ09');					// type 'contacts', 'thirdparties', 'contacts,thirdparties'
$format = GETPOST('format', 'alpha')?GETPOST('format', 'alpha'):'xml';
if (!in_array($format, array('xml', 'csv'))) {
	$format = 'xml';
}

$phonetag = getDolGlobalString('IPPHONE_XMLTAG', 'CiscoIPPhoneDirectory');	// May be also 'ThomsonDirectory, YeaLinkDirectory, ...'
$includeMembers = isModEnabled('member') ? getDolGlobalInt('IPPHONE_INCLUDE_MEMBERS', 0) : 0;
$contactNameFormat = getDolGlobalString('IPPHONE_CONTACT_NAME_FORMAT', 'thirdparty_first_last');

if (!isModEnabled("ipphone")) {
	accessforbidden('', 1, 1, 1);
}

$langs->load("ipphone@ipphone");



/*
 * View
 */

// The export is refused while no key is set, so the phone directory is never public
$exportkey = getDolGlobalString('IPPHONE_EXPORTKEY');
if ($exportkey === '' || !hash_equals($exportkey, (string) $key)) {
	$user->getrights();

	llxHeaderVierge();
	print '<div class="error">Bad value for key.</div>';
	llxFooterVierge();
	exit;
}


top_httphead("text/".$format);
header('Content-disposition: attachment; filename="phone_annuary.'.$format.'"');
header("Connection: close");
header("Expires: -1");


// Request to get list of thirdparties and contacts. Filter on phone defined or not is done later.
$sql = '';
$sql .= "select s.rowid, s.nom as name, s.phone";
$sql .= ", p.rowid as contactid, p.lastname, p.firstname, p.phone as contactphone, p.phone_mobile as contactphonemobile";
$sql .= " FROM ".MAIN_DB_PREFIX."societe as s";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."socpeople as p ON p.fk_soc = s.rowid AND p.priv = 0";
$sql .= " WHERE s.entity IN (".getEntity('societe').")";
if ($search) {
	$sql.= " AND (p.rowid IS NULL or (s.nom LIKE '".$db->escape($search)."%' OR p.lastname LIKE '".$db->escape($search)."%' OR p.firstname LIKE '".$db->escape($search)."%'))";
}


$phoneaddedforthisthird=array();

//print $sql;
dol_syslog("ipphone sql=".$sql);
$resql=$db->query($sql);
if ($resql) {
	$num=$db->num_rows($resql);
	$i = 0;

	if ($format == 'xml') {
		print("<".dol_string_nohtmltag($phonetag).">\n");

		$appli = constant('DOL_APPLICATION_TITLE');

		print('<Title>'.dol_string_nohtmltag($appli)." Directory</Title>\n");
		print("<Prompt>".dolXMLEncodeipphone($langs->transnoentitiesnoconv("SelectTheUser"))."</Prompt>\n");
	}

	while ($i < $num) {
		$obj = $db->fetch_object($resql);
		//debug
		//var_dump($obj);
		if ($obj->phone || (getDolGlobalInt('IPPHONE_SHOW_NO_PHONE') && (empty($obj->contactid) || (empty($obj->contactphone) && empty($obj->contactphonemobile))))) {
			// Record for thirdparty (only if not already output)
			if (empty($phoneaddedforthisthird[$obj->rowid])) {
				if ($format == 'xml') {
					print "<DirectoryEntry>\n";
					print "\t<Name>";
					//print $obj->rowid.'/'.$obj->contact_id.' ';
					print dolXMLEncodeipphone($obj->name);
					print "</Name>\n";
					print "\t<Telephone>";
					print dolXMLEncodeipphone(str_replace(' ', '', (string) $obj->phone));
					print "</Telephone>\n";
					print "</DirectoryEntry>\n";
				}
				if ($format == 'csv') {
					print '"'.str_replace('"', '""', (string) $obj->name).'","'.str_replace(array(' ', '"'), array('', '""'), (string) $obj->phone).'"'."\n";
				}
			}
			$phoneaddedforthisthird[$obj->rowid]=$obj->rowid.'_'.str_replace(' ', '', (string) $obj->phone);
		}
		$contactLabel = ipphoneFormatContactName($obj->firstname, $obj->lastname, $obj->name, $contactNameFormat);
		if ($obj->contactphone) {
			if ($format == 'xml') {
				print "<DirectoryEntry>\n";
				print "\t<Name>";
				//print $obj->rowid.'/'.$obj->contact_id.' ';
				print dolXMLEncodeipphone($contactLabel);
				print "</Name>\n";
				print "\t<Telephone>";
				print dolXMLEncodeipphone(str_replace(' ', '', (string) $obj->contactphone));
				print "</Telephone>\n";
				print "</DirectoryEntry>\n";
			}
			if ($format == 'csv') {
				print '"'.str_replace('"', '""', $contactLabel).'","'.str_replace(array(' ', '"'), array('', '""'), (string) $obj->contactphone).'"'."\n";
			}
		}
		if ($obj->contactphonemobile) {
			if ($format == 'xml') {
				print "<DirectoryEntry>\n";
				print "\t<Name>";
				//print $obj->rowid.'/'.$obj->contact_id.' ';
				print dolXMLEncodeipphone($contactLabel);
				print "</Name>\n";
				print "\t<Telephone>";
				print dolXMLEncodeipphone(str_replace(' ', '', (string) $obj->contactphonemobile));
				print "</Telephone>\n";
				print "</DirectoryEntry>\n";
			}
			if ($format == 'csv') {
				print '"'.str_replace('"', '""', $contactLabel).'","'.str_replace(array(' ', '"'), array('', '""'), (string) $obj->contactphonemobile).'"'."\n";
			}
		}

		$i++;
	}

	if ($includeMembers) {
		$sqlMembers = "SELECT a.rowid, a.lastname, a.firstname, a.societe, s.nom as socname,";
		$sqlMembers .= " a.phone, a.phone_perso, a.phone_mobile";
		$sqlMembers .= " FROM ".MAIN_DB_PREFIX."adherent as a";
		$sqlMembers .= " LEFT JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = a.fk_soc";
		$sqlMembers .= " WHERE a.entity IN (".getEntity('adherent').")";
		$sqlMembers .= " AND a.statut = 1";
		if ($search) {
			$sqlMembers .= " AND (a.lastname LIKE '".$db->escape($search)."%'";
			$sqlMembers .= " OR a.firstname LIKE '".$db->escape($search)."%'";
			$sqlMembers .= " OR a.societe LIKE '".$db->escape($search)."%'";
			$sqlMembers .= " OR s.nom LIKE '".$db->escape($search)."%')";
		}

		dol_syslog("ipphone members sql=".$sqlMembers);
		$resqlMembers = $db->query($sqlMembers);
		if ($resqlMembers) {
			$numMembers = $db->num_rows($resqlMembers);
			$j = 0;
			while ($j < $numMembers) {
				$objMember = $db->fetch_object($resqlMembers);
				$memberCompany = !empty($objMember->socname) ? (string) $objMember->socname : trim((string) $objMember->societe);
				$memberName = dolGetFirstLastname((string) $objMember->firstname, (string) $objMember->lastname);
				if ($memberCompany !== '' && $memberName !== '') {
					$memberLabel = $memberCompany." - ".$memberName;
				} else {
					$memberLabel = ($memberName !== '' ? $memberName : $memberCompany);
				}

				$memberPhones = array();
				foreach (array($objMember->phone, $objMember->phone_perso, $objMember->phone_mobile) as $rawPhone) {
					$cleanPhone = str_replace(' ', '', trim((string) $rawPhone));
					if ($cleanPhone !== '' && !in_array($cleanPhone, $memberPhones, true)) {
						$memberPhones[] = $cleanPhone;
					}
				}

				foreach ($memberPhones as $memberPhone) {
					if ($format == 'xml') {
						print "<DirectoryEntry>\n";
						print "\t<Name>".dolXMLEncodeipphone($memberLabel)."</Name>\n";
						print "\t<Telephone>".dolXMLEncodeipphone($memberPhone)."</Telephone>\n";
						print "</DirectoryEntry>\n";
					}
					if ($format == 'csv') {
						print '"'.str_replace('"', '""', $memberLabel).'","'.str_replace('"', '""', $memberPhone).'"'."\n";
					}
				}
				$j++;
			}
			$db->free($resqlMembers);
		} else {
			dol_print_error($db);
		}
	}

	/*
			 print "<DirectoryEntry>\n";
			print "\t<Name>";
			print 'eee';
			print "</Name>\n";
			print "\t<Telephone></Telephone>\n";
			print "</DirectoryEntry>\n";
	*/

	if ($format == 'xml') {
		print("</".dol_string_nohtmltag($phonetag).">\n");
	}

	$db->free($resql);
} else dol_print_error($db);

$db->close();


/**
 * Format contact display name according to module setup
 *
 * @param	string	$firstname		Firstname
 * @param	string	$lastname		Lastname
 * @param	string	$thirdpartyName	Thirdparty name
 * @param	string	$format			Format key
 * @return	string					Formatted name
 */
function ipphoneFormatContactName($firstname, $lastname, $thirdpartyName = '', $format = 'thirdparty_first_last')
{
	$firstname = trim((string) $firstname);
	$lastname = trim((string) $lastname);
	$thirdpartyName = trim((string) $thirdpartyName);

	$firstLast = trim($firstname.' '.$lastname);
	$lastFirst = trim($lastname.' '.$firstname);

	switch ($format) {
		case 'thirdparty_last_first':
			if ($thirdpartyName !== '' && $lastFirst !== '') {
				return $thirdpartyName.' - '.$lastFirst;
			}
			return $lastFirst !== '' ? $lastFirst : $thirdpartyName;

		case 'first_last':
			return $firstLast !== '' ? $firstLast : $thirdpartyName;

		case 'last_first':
			return $lastFirst !== '' ? $lastFirst : $thirdpartyName;

		case 'first_last_thirdparty':
			if ($thirdpartyName !== '' && $firstLast !== '') {
				return $firstLast.' ('.$thirdpartyName.')';
			}
			return $firstLast !== '' ? $firstLast : $thirdpartyName;

		case 'last_first_thirdparty':
			if ($thirdpartyName !== '' && $lastFirst !== '') {
				return $lastFirst.' ('.$thirdpartyName.')';
			}
			return $lastFirst !== '' ? $lastFirst : $thirdpartyName;

		case 'thirdparty_first_last':
		default:
			if ($thirdpartyName !== '' && $firstLast !== '') {
				return $thirdpartyName.' - '.$firstLast;
			}
			return $firstLast !== '' ? $firstLast : $thirdpartyName;
	}
}


/**
 * Encode string for xml usage
 *
 * @param 	string	$string		String to encode
 * @return	string				String encoded
 */
function dolXMLEncodeipphone($string)
{
	return strtr((string) $string, array('\''=>'&apos;','"'=>'&quot;','&'=>'&amp;','<'=>'&lt;','>'=>'&gt;'));
}
